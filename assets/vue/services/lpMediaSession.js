export function createLpMediaSession({
  lpService,
  lpId,
  contextParams,
  runtime,
  runtimeVideo,
  isChangingItem,
  isLoading,
  isReportingMode,
  isSyncingRuntime,
}) {
  let runtimeSyncQueue = Promise.resolve()
  let pendingRuntimeSyncs = 0
  let videoBookmarkElement = null
  let videoBookmarkViewId = 0
  let videoBookmarkLastPosition = null
  function stopCurrentVideoPlayback() {
    const video = videoBookmarkElement || runtimeVideo.value?.element
    if (!(video instanceof HTMLVideoElement)) {
      return
    }

    try {
      video.pause()
    } catch (error) {
      console.warn("Unable to stop the current LP video before changing item.", error)
    }
  }

  function clearVideoBookmark() {
    videoBookmarkElement = null
    videoBookmarkViewId = 0
    videoBookmarkLastPosition = null
  }

  function prepareVideoBookmark(video) {
    if (!(video instanceof HTMLVideoElement) || video.readyState < 1) {
      return
    }

    const viewId = Number(runtime.value?.videoResumeItemViewId || 0)
    if (videoBookmarkElement === video && videoBookmarkViewId === viewId) {
      return
    }

    videoBookmarkElement = video
    videoBookmarkViewId = viewId
    const position = Number(runtime.value?.videoResumePosition || 0)
    videoBookmarkLastPosition = position
    if (viewId > 0 && Number.isFinite(video.duration) && position > 0 && position < video.duration) {
      video.currentTime = position
    }
  }

  function buildRuntimeSyncPayload() {
    const payload = { itemId: Number(runtime.value?.currentItemId || 0) }
    const video = videoBookmarkElement
    if (
      videoBookmarkViewId > 0 &&
      videoBookmarkViewId === Number(runtime.value?.videoResumeItemViewId || 0) &&
      video instanceof HTMLVideoElement &&
      video.readyState >= 1 &&
      Number.isFinite(video.duration) &&
      Number.isFinite(video.currentTime)
    ) {
      payload.videoResumeItemViewId = videoBookmarkViewId
      payload.videoResumePosition = video.ended ? 0 : Math.max(0, Math.min(604800, Math.floor(video.currentTime)))
    }
    return payload
  }

  // Serialize the existing sync requests so a pause/seek or navigation cannot overtake a timer sync.
  function enqueueRuntimeSync(payload) {
    const id = lpId.value
    const params = { ...contextParams.value }
    if (payload.videoResumeItemViewId) {
      videoBookmarkLastPosition = payload.videoResumePosition
    }
    pendingRuntimeSyncs += 1
    isSyncingRuntime.value = true
    runtimeSyncQueue = runtimeSyncQueue.then(async () => {
      try {
        await lpService.syncRuntime(id, params, payload)
      } catch (error) {
        if (
          payload.videoResumeItemViewId === videoBookmarkViewId &&
          payload.videoResumePosition === videoBookmarkLastPosition
        ) {
          videoBookmarkLastPosition = null
        }
        console.error("[LearningPathRuntime] Unable to synchronize runtime progress.", error)
      } finally {
        pendingRuntimeSyncs -= 1
        isSyncingRuntime.value = pendingRuntimeSyncs > 0
      }
    })
    return runtimeSyncQueue
  }

  function flushVideoBookmark() {
    const payload = buildRuntimeSyncPayload()
    if (!payload.videoResumeItemViewId || payload.videoResumePosition === videoBookmarkLastPosition) {
      return runtimeSyncQueue
    }
    return enqueueRuntimeSync(payload)
  }

  function handleVideoBookmarkChange(event) {
    if (event?.target !== videoBookmarkElement || isChangingItem.value || isLoading.value || isReportingMode.value) {
      return
    }
    void flushVideoBookmark()
  }

  function refreshBookmark() {
    if (videoBookmarkElement) prepareVideoBookmark(videoBookmarkElement)
  }
  return {
    stopCurrentVideoPlayback,
    clearVideoBookmark,
    prepareVideoBookmark,
    buildRuntimeSyncPayload,
    enqueueRuntimeSync,
    flushVideoBookmark,
    handleVideoBookmarkChange,
    refreshBookmark,
  }
}
