import { chromium } from "playwright"
import assert from "node:assert/strict"
import { execFileSync } from "node:child_process"
import { mkdtempSync, rmSync, createReadStream } from "node:fs"
import { tmpdir } from "node:os"
import { join } from "node:path"

// Mutates disposable fixtures. Two independent processes and logins avoid serializing on one PHP session.
const env = process.env
const baseURL = env.LP_TEST_URL
assert.equal(new URL(baseURL).hostname, "127.0.0.1")
assert.equal(env.LP_DISPOSABLE, "yes")
const cid = Number(env.LP_COURSE)
const node = Number(env.LP_NODE)
const quiz = Number(env.LP_QUIZ)
assert.ok([cid, node, quiz].every((v) => Number.isSafeInteger(v) && v > 0))
const dir = mkdtempSync(join(tmpdir(), "lp-packages-"))
const browsers = []
const headers = { "sec-fetch-site": "same-origin" }
async function session(username, password) {
  const browser = await chromium.launch({ executablePath: env.CHROMIUM_PATH })
  browsers.push(browser)
  const ctx = await browser.newContext({ baseURL, serviceWorkers: "block" })
  const login = await ctx.request.post("/login_json", { headers, data: { username, password }, maxRedirects: 0 })
  assert.equal(login.status(), 200)
  return ctx
}
try {
  execFileSync("python3", [
    "-c",
    `import sys,zipfile
for v in ['1.2','2004']:
 modern=v=='2004'
 ns='http://www.adlnet.org/xsd/adlcp_v1p3' if modern else 'http://www.adlnet.org/xsd/adlcp_rootv1p2'
 with zipfile.ZipFile(sys.argv[1]+'/'+v+'.zip','w') as z:
  z.writestr('imsmanifest.xml',f'''<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="qa" xmlns="http://www.imsglobal.org/xsd/imscp_v1p1" xmlns:adlcp="{ns}">
<metadata><schema>ADL SCORM</schema><schemaversion>{v}</schemaversion></metadata>
<organizations default="org"><organization identifier="org"><title>LiveLMS {v}</title><item identifier="item" identifierref="resource"><title>QA page</title></item></organization></organizations>
<resources><resource identifier="resource" type="webcontent" adlcp:{"scormType" if modern else "scormtype"}="sco" href="index.html"><file href="index.html"/></resource></resources></manifest>''')
  z.writestr('index.html','''<!doctype html><body>starting<script>
let modern=!!parent.API_1484_11,api=parent.API_1484_11||parent.API;
let call=(m,...args)=>api[(modern?'':'LMS')+m](...args)
let key=modern?'cmi.location':'cmi.core.lesson_location'
call('Initialize','')
let before=call('GetValue',key)
document.body.innerText=(modern?'2004':'1.2')+':'+(before||'fresh')
if(!before){call('SetValue',key,'step3');call('SetValue',modern?'cmi.completion_status':'cmi.core.lesson_status','incomplete');call('SetValue',modern?'cmi.exit':'cmi.core.exit','suspend');call('Commit','')}
</script></body>''')`,
    dir,
  ])
  const admin = await session(env.LP_TEACHER, env.LP_TEACHER_PASS)
  const page = await admin.newPage()
  const failures = []
  page.on("pageerror", (err) => failures.push(err.message))
  page.on("response", (response) => {
    if (response.status() >= 400 && response.url().includes("/api/learning_paths/")) failures.push(response.status())
  })
  for (const version of ["1.2", "2004"]) {
    const imp = await admin.request.post("/api/learning_paths/scorm/import?cid=" + cid, {
      headers,
      multipart: { package: createReadStream(join(dir, version + ".zip")) },
    })
    assert.equal(imp.status(), 201)
    const id = (await imp.json()).items[0].id
    const url = "/resources/lp/" + node + "/" + id + "/runtime?cid=" + cid + "&gid=0&sid=0"
    const commit = page.waitForResponse(
      (r) => r.url().includes("/runtime/scorm/commit") && r.request().method() === "POST",
    )
    await page.goto(url)
    const frame = page.frameLocator(".lp-runtime-iframe").locator("body")
    await frame.filter({ hasText: version + ":fresh" }).waitFor()
    assert.ok((await commit).ok())
    await page.reload()
    await frame.filter({ hasText: version + ":step3" }).waitFor()
    console.log("SCORM", version, "ZIP import, launch, commit and resume passed")
  }
  assert.deepEqual(failures, [])
  const pages = []
  for (let i = 0; i < 2; i++) {
    const learner = await session(env.LP_LEARNER, env.LP_LEARNER_PASS)
    const tab = await learner.newPage()
    await tab.goto("/", { waitUntil: "commit" })
    await tab.waitForLoadState("domcontentloaded")
    pages.push(tab)
  }
  if (env.LP_VIDEO_PATH) {
    const videoPage = pages[0]
    const videoUrl = "/resources/lp/" + node + "/" + Number(env.LP_VIDEO_PATH) + "/runtime?cid=" + cid + "&gid=0&sid=0"
    await videoPage.goto(videoUrl)
    const movie = videoPage.locator(".media video")
    await movie.waitFor()
    await videoPage.waitForFunction(() => document.querySelector(".media video")?.duration > 48)
    const target = await movie.evaluate((el) => (Math.abs(el.currentTime - 47) < 1 ? 37 : 47))
    const saved = videoPage.waitForResponse(
      (r) =>
        r.url().includes("/runtime/sync") &&
        r
          .request()
          .postData()
          ?.includes('"videoResumePosition":' + target),
    )
    await movie.evaluate((el, t) => {
      el.currentTime = t
    }, target)
    assert.ok((await saved).ok())
    await videoPage.reload()
    await videoPage.waitForFunction(
      (t) => Math.abs((document.querySelector(".media video")?.currentTime || 0) - t) < 1,
      target,
    )
    console.log("Video position restored at", target, "seconds")
    const ended = videoPage.waitForResponse(
      (r) => r.url().includes("/runtime/sync") && r.request().postData()?.includes('"videoResumePosition":0'),
    )
    await movie.evaluate(async (el) => {
      el.muted = true
      el.currentTime = el.duration - 0.6
      await el.play()
    })
    assert.ok((await ended).ok())
    console.log("End of recording cleared the bookmark")
  }
  const url = "/api/exercise/runtime/" + quiz + "/attempt"
  const both = (path) =>
    Promise.all(
      pages.map((tab) =>
        tab.evaluate(
          async (endpoint) => {
            const response = await fetch(endpoint, {
              method: "POST",
              headers: { "Content-Type": "application/json", Accept: "application/json" },
              body: "{}",
            })
            const data = await response.json()
            return { code: response.status, id: data.attemptId, status: data.status }
          },
          path + "?cid=" + cid + "&sid=0&gid=0",
        ),
      ),
    )
  const starts = await both(url)
  assert.ok(starts[0].id > 0)
  assert.ok(starts.every((a) => a.code === 201 && a.status === "incomplete" && a.id === starts[0].id))
  const finishes = await both(url + "/" + starts[0].id + "/finish")
  assert.deepEqual(finishes.map((a) => a.code).sort(), [201, 404])
  assert.ok(finishes.some((a) => a.status === "completed" && a.id === starts[0].id))
  console.log("Two browsers shared one attempt and only one finish succeeded")
} finally {
  await Promise.all(browsers.map((b) => b.close()))
  rmSync(dir, { recursive: true, force: true })
}
