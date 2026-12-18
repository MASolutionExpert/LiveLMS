import assert from "node:assert/strict"
import { execFileSync } from "node:child_process"
import { chromium } from "playwright"

const title = 'تمرین "LTI" & ابزار'
const html = execFileSync(
  "php",
  [
    "-r",
    String.raw`
require "vendor/autoload.php";
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader("public/plugin/ImsLti/view"), ["strict_variables"=>true]);
echo $twig->render("start.tpl", ["tool"=>["title"=>$argv[1], "description"=>"آزمون <sample>"], "launch_url"=>"about:blank"]);
`,
    title,
  ],
  { encoding: "utf8" },
)
const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH })
try {
  const page = await browser.newPage()
  for (const [width, height] of [
    [320, 568],
    [1280, 900],
  ]) {
    await page.setViewportSize({ width, height })
    for (const dir of ["rtl", "ltr"]) {
      await page.setContent('<!doctype html><html dir="' + dir + '"><body>' + html + "</body></html>")
      const frame = page.getByTitle(title, { exact: true })
      assert.equal(await frame.getAttribute("src"), "about:blank")
      assert.equal(await page.locator("p").textContent(), "آزمون <sample>")
      assert.equal(await page.locator("p").evaluate((el) => getComputedStyle(el).direction), "rtl")
      const box = await frame.boundingBox()
      assert.ok(box.width > width * 0.9 && box.x >= 0 && box.x + box.width <= width)
      assert.ok(Math.abs(box.height - Math.min(700, height * 0.85)) < 1)
      console.log(width, dir, "LTI passed")
    }
  }
} finally {
  await browser.close()
}
