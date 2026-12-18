import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import { chromium } from "playwright"
import postcss from "postcss"
import tailwindcss from "tailwindcss"
import config from "../../tailwind.config.js"
import { parse } from "vue/compiler-sfc"

const source = (path) => readFileSync("assets/vue/" + path, "utf8")
const report = source("views/globalReporting/GlobalReportingLearnerSynthesis.vue")
const groups = source("views/globalReporting/GlobalReportingSectionView.vue")
const sidebar = source("composables/sidebarMenu.js")
const table = parse(report).descriptor.template.content.match(
  /<table\b[^>]*data-testid="learner-time-report"[\s\S]*?<\/table>/,
)?.[0]
assert.ok(table)
const indent = sidebar.match(/class: "(ps-4)"/)?.[1]
assert.ok(indent)
const border = groups.match(/groupStartKeys\.has\(column.key\) \? '(border-s) /)?.[1]
assert.ok(border)
const css = await postcss([
  tailwindcss({ ...config, content: [{ raw: report + groups + sidebar, extension: "html" }] }),
]).process("@tailwind base; @tailwind utilities;", { from: undefined })
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH })
try {
  const page = await browser.newPage()
  await page.setContent('<div id="app"></div>')
  await page.addStyleTag({ content: css.css })
  await page.addScriptTag({ path: "node_modules/vue/dist/vue.global.prod.js" })
  await page.evaluate(
    ({ table, indent, border }) => {
      window.Vue.createApp({
        template:
          '<div id="nav" class="' +
          indent +
          " " +
          border +
          '">دوره‌ها</div><div class="overflow-x-auto">' +
          table +
          "</div>",
        data: () => ({
          connectionDays: [
            {
              date: "2026-01-03",
              timeSeconds: 3723,
              connections: [
                {
                  sessionTitle: "کلاس ۱",
                  courseTitle: "LiveLMS فارسی",
                  loginDate: "2026-01-03 08:09",
                  logoutDate: "2026-01-03 09:11",
                  timeSeconds: 3723,
                },
              ],
            },
          ],
        }),
        methods: { formatDuration: () => "01:02:03", t: (k) => k },
      }).mount("#app")
    },
    { table, indent, border },
  )
  for (const width of [360, 1280]) {
    await page.setViewportSize({ width, height: 720 })
    for (const dir of ["rtl", "ltr"]) {
      const state = await page.evaluate((dir) => {
        document.documentElement.dir = dir
        const style = getComputedStyle(document.querySelector("#nav"))
        const cells = document.querySelectorAll("tbody tr:first-child td")
        const first = cells[0].getBoundingClientRect()
        const last = cells[4].getBoundingClientRect()
        const clock = cells[4].querySelector("bdi")
        return [
          style.paddingLeft,
          style.paddingRight,
          style.borderLeftWidth,
          style.borderRightWidth,
          first.x > last.x,
          getComputedStyle(cells[4]).textAlign,
          getComputedStyle(clock).direction,
          clock.textContent,
          document.documentElement.scrollWidth <= innerWidth,
        ]
      }, dir)
      const rtl = dir === "rtl"
      assert.deepEqual(state, [
        ...(rtl ? ["0px", "16px", "0px", "1px"] : ["16px", "0px", "1px", "0px"]),
        rtl,
        "end",
        "ltr",
        "01:02:03",
        true,
      ])
      console.log(width, dir, "passed")
    }
  }
} finally {
  await browser.close()
}
