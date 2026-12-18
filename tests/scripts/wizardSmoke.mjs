import { chromium } from "playwright"
import { randomBytes } from "node:crypto"
import assert from "node:assert/strict"
assert.equal(process.cwd(), process.env.d + "/mount")
const password = randomBytes(18).toString("hex") + "Aa!"
const browser = await chromium.launch({ executablePath: process.cwd() + "/var/pw-review/chromium" })
const page = await browser.newPage()
page.setDefaultTimeout(7500)
const url = "http://127.0.0.1:18523/main/install/index.php"
const click = async (name) => {
  await page.locator('[name="' + name + '"]').click()
  console.log(name)
}
const fill = async (values) => {
  for (const [id, value] of Object.entries(values)) await page.locator("#" + id).fill(value)
}
try {
  await page.goto(url)
  await click("step1")
  await click("step2_install")
  await page.locator("#accept_licence").check()
  await click("step3")
  await fill({
    dbHostForm: process.env.d,
    dbPortForm: "55453",
    dbUsernameForm: "wizard_app",
    dbPassForm: "dummy",
    dbNameForm: "wizard_test",
  })
  await click("step3")
  await click("step4")
  const username = await page.locator("#loginForm").inputValue()
  await fill({
    passForm: password,
    emailForm: "admin@example.test",
    mailerDsn: "null://null",
    mailerFromEmail: "mail@example.test",
    mailerFromName: "LiveLMS",
  })
  await click("step5")
  await page.locator("#button_step6").click({ timeout: 180000 })
  await page
    .getByText(/Go to your newly created portal/i)
    .first()
    .waitFor({ timeout: 120000 })
  console.log("installed")
  const lock = await page.request.get(url)
  assert.equal(lock.status(), 409)
  console.log("installer locked")
  const login = await page.request.post(new URL("/login_json", url).href, {
    data: { username, password },
    headers: { "Sec-Fetch-Site": "same-origin" },
    timeout: 60000,
  })
  assert.equal(login.status(), 200)
  assert.equal((await login.json()).username, username)
  console.log("admin login passed")
} finally {
  await browser.close()
}
