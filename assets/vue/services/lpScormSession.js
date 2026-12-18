import { createScormRuntimeApi } from "./scormRuntimeApi"

export function createLpScormSession({ lpService, lpId, contextParams, scheduleRuntimeRefresh, handleScormNavigate }) {
  let scormRuntimeContext = null
  let scormRuntimeKey = ""
  let toolboxCommitQueue = Promise.resolve()
  let toolboxPendingCommit = null
  let toolboxPendingCommitCount = 0
  function clearScormRuntime() {
    if (window.API === scormRuntimeContext?.api12) {
      delete window.API
    }
    if (window.api === scormRuntimeContext?.api12) {
      delete window.api
    }
    if (window.API_1484_11 === scormRuntimeContext?.api2004) {
      delete window.API_1484_11
    }
    if (window.api_1484_11 === scormRuntimeContext?.api2004) {
      delete window.api_1484_11
    }

    scormRuntimeContext?.destroy()
    scormRuntimeContext = null
    scormRuntimeKey = ""
  }

  async function flushScormRuntime(reason = "flush") {
    if (!scormRuntimeContext) {
      return
    }

    await scormRuntimeContext.flush(reason)
  }

  function queueToolboxScormCommit(itemId, payload) {
    const pathId = lpId.value
    const params = { ...contextParams.value }
    const queuedPayload = {
      ...payload,
      values: { ...(payload?.values || {}) },
      changedKeys: [...(payload?.changedKeys || [])],
    }

    toolboxPendingCommit = {
      itemId,
      payload: queuedPayload,
      pathId,
      params,
    }
    toolboxPendingCommitCount += 1

    const persist = async () => {
      let persisted = false

      try {
        await lpService.commitScormRuntime(pathId, itemId, params, queuedPayload)
        persisted = true
      } catch (error) {
        console.warn("Unable to persist Toolbox SCORM progress.", error)
        throw error
      } finally {
        toolboxPendingCommitCount = Math.max(0, toolboxPendingCommitCount - 1)
        if (toolboxPendingCommitCount === 0 && persisted) {
          toolboxPendingCommit = null
        }
      }
    }

    toolboxCommitQueue = toolboxCommitQueue.then(persist, persist)

    return toolboxCommitQueue
  }

  async function waitForToolboxScormCommits() {
    while (toolboxPendingCommitCount > 0) {
      const queue = toolboxCommitQueue
      try {
        await queue
      } catch {
        // The commit failure is already logged by queueToolboxScormCommit().
      }

      if (queue === toolboxCommitQueue && toolboxPendingCommitCount === 0) {
        break
      }
    }
  }

  function flushPendingToolboxCommitBeacon(reason = "pagehide") {
    if (!toolboxPendingCommit) {
      return
    }

    const { itemId, payload, pathId, params } = toolboxPendingCommit
    const values = { ...(payload.values || {}) }
    const sessionTimeKey = payload.version === "2004" ? "cmi.session_time" : "cmi.core.session_time"
    delete values[sessionTimeKey]

    lpService.commitScormRuntimeBeacon(pathId, itemId, params, {
      ...payload,
      values,
      changedKeys: (payload.changedKeys || []).filter((key) => key !== sessionTimeKey),
      reason,
    })
  }

  function installScormRuntime(data, { forceRecreate = false } = {}) {
    const pathId = lpId.value
    const params = { ...contextParams.value }
    const config = data?.scorm || {}
    const itemId = Number(data?.currentItemId || 0)
    const itemViewId = Number(config.itemViewId || 0)
    const version = String(config.version || "")
    const itemType = String(config.itemType || "").toLowerCase()
    const toolboxBridgeOwnsRuntime = Boolean(data?.isToolboxContent) || itemType === "toolbox"
    const key = config.enabled && itemId > 0 && itemViewId > 0 ? `${lpId.value}:${itemId}:${itemViewId}:${version}` : ""

    if (!key || toolboxBridgeOwnsRuntime) {
      clearScormRuntime()
      return
    }
    if (key === scormRuntimeKey && scormRuntimeContext && !forceRecreate) {
      return
    }

    clearScormRuntime()

    scormRuntimeContext = createScormRuntimeApi({
      version,
      initialValues: config.values || {},
      forceCommit: Boolean(config.forceCommit),
      debug: Boolean(config.debug),
      lpId: pathId,
      itemId,
      itemViewId,
      lpViewId: Number(config.lpViewId || 0),
      userId: Number(config.userId || 0),
      lpType: Number(config.lpType || 0),
      itemType: String(config.itemType || ""),
      hasNextItem: Boolean(data?.nextItemId),
      hasPreviousItem: Boolean(data?.previousItemId),
      commit: async (payload) => {
        await lpService.commitScormRuntime(pathId, itemId, params, {
          ...payload,
          itemId,
          itemViewId,
          version,
        })
      },
      beacon: (payload) =>
        lpService.commitScormRuntimeBeacon(pathId, itemId, params, {
          ...payload,
          itemId,
          itemViewId,
          version,
        }),
      onCommitted: scheduleRuntimeRefresh,
      onNavigate: (navRequest) => handleScormNavigate(navRequest, data),
    })
    scormRuntimeKey = key

    if (version === "2004") {
      window.API_1484_11 = scormRuntimeContext.api2004
      window.api_1484_11 = scormRuntimeContext.api2004
      delete window.API
      delete window.api
    } else {
      window.API = scormRuntimeContext.api12
      window.api = scormRuntimeContext.api12
      delete window.API_1484_11
      delete window.api_1484_11
    }
  }

  const scormLog = (...args) => scormRuntimeContext?.logLms(...args)
  const scormBeacon = (reason) => scormRuntimeContext?.flushBeacon(reason)
  return {
    clearScormRuntime,
    flushScormRuntime,
    installScormRuntime,
    queueToolboxScormCommit,
    waitForToolboxScormCommits,
    flushPendingToolboxCommitBeacon,
    scormLog,
    scormBeacon,
  }
}
