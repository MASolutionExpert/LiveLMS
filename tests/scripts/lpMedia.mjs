import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import { execFileSync } from "node:child_process"
import { chromium } from "playwright"
import { parse, compileScript, compileStyle } from "vue/compiler-sfc"

const source = (path) => readFileSync(path, "utf8")
import { mkdtempSync, rmSync } from "node:fs"
import { tmpdir } from "node:os"
const dir = mkdtempSync(tmpdir() + "/livelms-video-")
let fixture
try {
  execFileSync("ffmpeg", [
    "-loglevel",
    "error",
    "-f",
    "lavfi",
    "-i",
    "testsrc2=size=160x90:rate=5",
    "-t",
    "14",
    "-c:v",
    "libvpx",
    "-threads",
    "1",
    "-f",
    "webm",
    dir + "/clip.webm",
  ])
  fixture = readFileSync(dir + "/clip.webm")
} finally {
  rmSync(dir, { recursive: true })
}
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH })
try {
  const page = await browser.newPage({ viewport: { width: 360, height: 640 } })
  const errors = []
  page.on("pageerror", (error) => errors.push(error.message))
  const { descriptor } = parse(source("assets/vue/components/lp/LpVideoPlayer.vue"))
  const script = compileScript(descriptor, { id: "media", inlineTemplate: true })
  const js = script.content
    .replace(/import (.*?) from ["']vue["']/g, (_, names) => "const " + names.replaceAll(" as ", ":") + " = Vue")
    .replace(/import .* from ["']vue-i18n["']/, "const useI18n=()=>({t:key=>key})")
    .replace("export default", "const Player =")
  await page.setContent('<html dir="rtl"><body><div id="mount" style="height:440px"></div></body></html>')
  await page.addScriptTag({ path: "node_modules/vue/dist/vue.global.prod.js" })
  await page.addStyleTag({ content: compileStyle({ source: descriptor.styles[0].content, id: "media" }).code })
  await page.addScriptTag({
    content:
      js +
      `
 window.events=[]
 window.clip=URL.createObjectURL(new Blob([Uint8Array.from(atob("${fixture.toString("base64")}"),c=>c.charCodeAt(0))],{type:"video/webm"}))
 Vue.createApp({render:()=>Vue.h(Player,{src:clip,onLoadedmetadata:()=>events.push('ready'),onEnded:()=>events.push('end'),onPause:()=>events.push('pause'),onSeeked:()=>events.push('seek')})}).mount('#mount')`,
  })
  const video = page.locator("video")
  await page.waitForFunction(() => window.events?.includes("ready"), null, { timeout: 5000 })
  await video.evaluate(async (el) => {
    el.muted = true
    await el.play()
    el.pause()
  })
  await page.locator("select").selectOption("1.5")
  assert.equal(await video.evaluate((el) => el.playbackRate), 1.5)
  await page.getByText("+10", { exact: true }).click()
  assert.ok(await video.evaluate((el) => el.currentTime >= 10))
  await page.getByText("−10", { exact: true }).click()
  assert.ok(await video.evaluate((el) => el.currentTime < 1))
  await video.evaluate((el) => {
    el.currentTime = el.duration - 0.4
    return el.play()
  })
  await page.waitForFunction(() => window.events.includes("end"), null, { timeout: 5000 })
  assert.ok(await page.evaluate(() => window.events.includes("seek") && window.events.includes("pause")))
  await video.evaluate((el) => {
    el.src = "data:video/webm,invalid"
  })
  await page.getByRole("alert").waitFor({ timeout: 5000 })
  await page.getByText("Retry").click()
  await page.getByRole("alert").waitFor({ timeout: 5000 })
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
  console.log("Video playback, pause, rate, seek, end, failure, retry and RTL width passed")
  await page.addScriptTag({
    content: source("assets/vue/services/scormRuntimeApi.js").replace("export function", "function"),
  })
  for (const version of ["1.2", "2004"]) {
    const result = await page.evaluate(async (version) => {
      const commits = []
      const ctx = window.createScormRuntimeApi({ version, initialValues: {}, commit: async (p) => commits.push(p) })
      const legacy = version === "1.2"
      const api = legacy ? ctx.api12 : ctx.api2004
      const key = legacy ? "cmi.core.lesson_location" : "cmi.location"
      const call = (name, ...args) => api[(legacy ? "LMS" : "") + name](...args)
      const values = [
        call("Initialize", ""),
        call("SetValue", key, "lesson-2"),
        call("GetValue", key),
        call("Commit", ""),
        call(legacy ? "Finish" : "Terminate", ""),
      ]
      await ctx.flush()
      ctx.destroy()
      return [values, commits.at(-1)?.values[key], commits.at(-1)?.terminated]
    }, version)
    assert.deepEqual(result, [["true", "true", "lesson-2", "true", "true"], "lesson-2", true])
    console.log("SCORM", version, "API lifecycle passed")
  }
  // Exercise the real layout template with a synthetic course and stubbed app services.
  const shell = parse(source("assets/vue/views/lp/LpRuntime.vue")).descriptor
  await page.addStyleTag({ content: compileStyle({ source: shell.styles[1].content, id: "shell" }).code })
  await page.evaluate((template) => {
    document.body.innerHTML = '<div id="shell"></div>'
    const app = window.Vue.createApp({
      template,
      data: () => ({
        runtime: { title: "دوره", nextItemId: 2, currentItemId: 1 },
        currentItem: { title: "درس ".repeat(60) },
        tocCollapsed: true,
        menuOpen: false,
        progressValue: 25,
        activeContentUrl: "about:blank",
      }),
      methods: {
        t: (key) => key,
        toggleToc() {
          this.tocCollapsed = !this.tocCollapsed
        },
        openItem(id) {
          this.runtime.currentItemId = id
        },
      },
    })
    app.component("BaseButton", { template: "<button type='button'>●</button>" })
    app.component("BaseDialog", { render: () => null })
    app.component("BaseIcon", { render: () => null })
    app.mount("#shell")
  }, shell.template.content)
  for (const [width, dir] of [
    [360, "rtl"],
    [1280, "ltr"],
  ]) {
    await page.setViewportSize({ width, height: 640 })
    await page.evaluate((d) => (document.documentElement.dir = d), dir)
    const bar = await page.locator(".lesson-bar").boundingBox()
    const stage = await page.locator(".lp-runtime-iframe").boundingBox()
    assert.ok(stage.y >= bar.height && stage.y + stage.height <= 641)
    const toggle = page.locator("#lp-runtime-collapse-button")
    await toggle.click({ timeout: 2000 })
    assert.equal(await toggle.getAttribute("aria-expanded"), "true")
    await toggle.click({ timeout: 2000 })
    await page.locator("#lp-runtime-navigation-next").click({ timeout: 2000 })
    assert.ok(await page.evaluate(() => document.querySelector(".lesson-bar").scrollWidth <= innerWidth))
  }
  console.log("Compact and desktop lesson navigation passed")

  assert.deepEqual(errors, [])
} finally {
  await browser.close()
}
