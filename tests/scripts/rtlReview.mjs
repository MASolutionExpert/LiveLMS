import assert from "node:assert/strict"
import { spawnSync } from "node:child_process"
import { readFileSync } from "node:fs"
const result = spawnSync(process.execPath, ["tests/scripts/check-rtl-classes.cjs", "assets/vue"], { encoding: "utf8" })
assert.equal(result.status, 1, result.stderr || result.stdout)
const actual = []
let file
for (const line of result.stdout.split("\n")) {
  if (line.startsWith("assets/vue/")) file = line.split(" ")[0]
  const match = line.match(/^ {2}(\d+): /)
  if (match) actual.push([file, readFileSync(file, "utf8").split("\n")[Number(match[1]) - 1].trim()])
}
const expected = JSON.parse(readFileSync(new URL("./rtlReviewed.json", import.meta.url), "utf8"))
assert.deepEqual(actual.sort(), expected.sort(), "Review physical positioning changes against docs/FRONTEND_RTL.md")
console.log(actual.length, "reviewed geometry and component API uses, no unexpected matches")
