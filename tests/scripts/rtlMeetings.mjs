import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import { chromium } from "playwright"
import { compileScript, parse } from "vue/compiler-sfc"
import postcss from "postcss"
import tailwindcss from "tailwindcss"
import config from "../../tailwind.config.js"

const source = readFileSync("assets/vue/components/conference/CourseMeetings.vue", "utf8")
const region = parse(readFileSync("assets/vue/components/basecomponents/BaseTableRegion.vue", "utf8")).descriptor
  .template.content
const component = compileScript(parse(source).descriptor, { id: "room", inlineTemplate: true }).content
const css = await postcss([tailwindcss({ ...config, content: [{ raw: source + region, extension: "vue" }] })]).process(
  "@tailwind base; @tailwind utilities;",
  { from: undefined },
)
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH })
try {
  for (const [locale, dir] of [
    ["fa_IR", "rtl"],
    ["en_US", "ltr"],
  ]) {
    const messages = locale === "fa_IR" ? JSON.parse(readFileSync("assets/locales/fa_IR.json", "utf8")) : {}
    for (const width of [360, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 760 }, timezoneId: "Asia/Tehran" })
      page.setDefaultTimeout(5000)
      let post
      let teacher = true
      const now = Math.floor(Date.now() / 1000)
      await page.route("**/*", (route) => {
        const req = route.request()
        const path = new URL(req.url()).pathname
        if (path === "/")
          return route.fulfill({
            contentType: "text/html",
            body: '<!doctype html><html dir="' + dir + '"><meta charset="utf-8"><div id="app"></div></html>',
          })
        if (path === "/conference/plugnmeet/course/7/2") {
          if (new URL(req.url()).searchParams.has("attendance"))
            return route.fulfill({ json: [{ title: "درس", name: "دانشجو", first: now - 80, last: now, seconds: 80 }] })
          if (req.method() === "POST") post = new URLSearchParams(req.postData())
          return route.fulfill({
            json: {
              token: teacher ? "test-csrf" : null,
              items: [
                { title: "درس LiveLMS", start: now - 120, end: now + 600, join: "/conference/plugnmeet/join/42" },
              ],
            },
          })
        }
        return route.abort()
      })
      await page.goto("https://lms.example.test/")
      await page.addStyleTag({ content: css.css })
      await page.addScriptTag({ path: "node_modules/vue/dist/vue.global.prod.js" })
      await page.addScriptTag({ path: "node_modules/vue-i18n/dist/vue-i18n.global.prod.js" })
      const script = component
        .replace(
          /import BaseTableRegion from [^\n]+/,
          () => "const BaseTableRegion = { props:['label'],template:" + JSON.stringify(region) + "}",
        )
        .replace(
          /import \{([^}]+)\} from ["'](vue|vue-i18n)["']/g,
          (_, names, pkg) =>
            "const {" + names.replaceAll(" as ", ":") + "} = window." + (pkg === "vue" ? "Vue" : "VueI18n"),
        )
        .replace("export default", "const Room =")
      await page.addScriptTag({
        content:
          "(()=>{" +
          script +
          "\nwindow.mountTest=()=>{ const app=Vue.createApp(Room,{courseId:7,sessionId:2});app.use(VueI18n.createI18n({legacy:false,locale:" +
          JSON.stringify(locale) +
          ",messages:" +
          JSON.stringify({ [locale]: messages }) +
          "}));app.mount('#app');return app}})()",
      })
      await page.evaluate(() => {
        window.roomApp = window.mountTest()
      })
      await page.locator("summary").first().click()
      await page.locator("input[dir=auto]").fill("کلاس")
      await page.locator("input[type=datetime-local]").fill("2030-01-02T13:30")
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
      await Promise.all([page.waitForRequest((r) => r.method() === "POST"), page.locator("button").click()])
      assert.equal(post.get("_token"), "test-csrf")
      assert.equal(Number(post.get("start")), Date.parse("2030-01-02T10:00:00Z") / 1000)
      await page.locator("summary").last().click()
      await page.locator("tbody td").last().waitFor({ timeout: 4000 })
      assert.equal(await page.locator("tbody td").last().textContent(), "80")
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
      teacher = false
      await page.evaluate(() => {
        window.roomApp.unmount()
        window.mountTest()
      })
      assert.equal(await page.locator("a").getAttribute("href"), "/conference/plugnmeet/join/42")
      assert.equal(await page.locator("form").count(), 0)
      await page.close()
      console.log(width, dir, "passed")
    }
  }
} finally {
  await browser.close()
}

const home = parse(readFileSync("assets/vue/views/course/CourseHome.vue", "utf8")).descriptor
const markup = home.template.content
const grid = markup.slice(markup.indexOf('id="course-tools"'), markup.indexOf("<ShortCutList"))
assert.match(grid, /<CourseTool\s/)
assert.match(grid, /@click="showMeetings = true"/)
assert.match(markup, /<BaseDialog[^>]*showMeetings[^>]*>\s*<CourseMeetings/)
assert.doesNotMatch(home.source, /\/academy|forumAutoLaunch/)
