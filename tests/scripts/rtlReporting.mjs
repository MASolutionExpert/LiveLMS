import assert from "node:assert/strict"
import { readFileSync } from "node:fs"
import { chromium } from "playwright"
import postcss from "postcss"
import tailwindcss from "tailwindcss"
import config from "../../tailwind.config.js"
import { parse } from "vue/compiler-sfc"

const source = (path) => readFileSync("assets/vue/" + path, "utf8")
const region = source("components/basecomponents/BaseTableRegion.vue")
const regionTemplate = parse(region).descriptor.template.content
const timer = source("components/course/CourseTimeSpentClock.vue")
const timerTemplate = parse(timer).descriptor.template.content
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
  tailwindcss({ ...config, content: [{ raw: report + groups + sidebar + region + timer, extension: "html" }] }),
]).process("@tailwind base; @tailwind utilities;", { from: undefined })
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH })
try {
  const page = await browser.newPage()
  await page.setContent('<div id="app"></div>')
  await page.addStyleTag({ content: css.css })
  await page.addScriptTag({ path: "node_modules/vue/dist/vue.global.prod.js" })
  await page.evaluate(
    ({ table, indent, border, timerTemplate, regionTemplate }) => {
      window.Vue.createApp({
        components: {
          BaseIcon: { template: "<i></i>" },
          BaseTableRegion: { props: ["label"], template: regionTemplate },
        },
        template:
          '<div id="nav" tabindex="-1" class="' +
          indent +
          " " +
          border +
          '">دوره‌ها</div><BaseTableRegion label="گزارش زمان">' +
          table +
          "</BaseTableRegion>" +
          timerTemplate,
        data: () => ({
          enabled: true,
          formattedTime: "01:02:03",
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
    { table, indent, border, timerTemplate, regionTemplate },
  )
  for (const width of [320, 360, 768, 1280]) {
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
      const timerState = await page.getByRole("timer").evaluate((el) => {
        const rect = el.getBoundingClientRect()
        return [
          Math.round(rect.left),
          Math.round(innerWidth - rect.right),
          getComputedStyle(el.querySelector("span")).direction,
        ]
      })
      assert.equal(timerState[rtl ? 1 : 0], 16)
      assert.equal(timerState[2], "ltr")
      const panel = page.getByRole("region", { name: "گزارش زمان" })
      await page.locator("#nav").focus()
      await page.keyboard.press("Tab")
      assert.ok(
        await panel.evaluate((el) => el === document.activeElement && getComputedStyle(el).overflowX === "auto"),
      )
      if (width <= 360) {
        await panel.evaluate((el) => {
          el.querySelector("table").style.minWidth = "700px"
          el.scrollLeft = 0
        })
        await page.keyboard.press(rtl ? "ArrowLeft" : "ArrowRight")
        await page.waitForFunction(() => Math.abs(document.querySelector('[role="region"]').scrollLeft) > 0)
        assert.ok(
          await panel.evaluate(
            (el) => el.scrollWidth > el.clientWidth && document.documentElement.scrollWidth <= innerWidth,
          ),
        )
        await panel.evaluate((el) => el.querySelector("table").style.removeProperty("min-width"))
      }
      console.log(width, dir, "passed")
    }
  }
} finally {
  await browser.close()
}
