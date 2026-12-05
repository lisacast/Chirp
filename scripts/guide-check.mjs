#!/usr/bin/env node
// Lists help-guide articles, and the Terms / Privacy pages, whose source files changed
// after they were last checked. Run before every deploy:  node scripts/guide-check.mjs
// Exit code 1 if anything needs a look (so it can gate a deploy script).
// After updating an article or policy, set its `checked` date in src/data/guide.ts.
import { readFileSync, existsSync } from "node:fs";
import { execFileSync } from "node:child_process";

const src = readFileSync(new URL("../src/data/guide.ts", import.meta.url), "utf8");
const C = (src.match(/const C = "(\d{4}-\d{2}-\d{2})"/) || [])[1];

function lastChange(file) {
  try {
    const out = execFileSync("git", ["log", "-1", "--format=%cs", "--", file], { encoding: "utf8" }).trim();
    const dirty = execFileSync("git", ["status", "--porcelain", "--", file], { encoding: "utf8" }).trim();
    return dirty ? new Date().toISOString().slice(0, 10) : out;
  } catch {
    return "";
  }
}
const date = (s) => (s === "C" ? C : s.replace(/"/g, ""));

const items = [];
for (const m of src.matchAll(/slug: "([^"]+)"[\s\S]*?title: "([^"]+)"[\s\S]*?sources: \[([^\]]*)\],\s*checked: (C|"[\d-]+")/g)) {
  items.push({ kind: "Guide", name: m[2], id: `/guide/${m[1]}/`, files: [...m[3].matchAll(/"([^"]+)"/g)].map((x) => x[1]), checked: date(m[4]) });
}
for (const m of src.matchAll(/name: "([^"]+)",\s*page: "([^"]+)",\s*checked: (C|"[\d-]+"),\s*watch: \[([^\]]*)\]/g)) {
  items.push({ kind: "Policy", name: m[1], id: m[2], files: [m[2], ...[...m[4].matchAll(/"([^"]+)"/g)].map((x) => x[1])], checked: date(m[3]) });
}

let stale = 0;
for (const it of items) {
  const changed = it.files
    .map((f) => ({ f, d: existsSync(f) ? lastChange(f) : "missing" }))
    .filter((x) => x.d === "missing" || (x.d && x.d > it.checked));
  if (changed.length) {
    stale++;
    console.log(`\n${it.kind}: ${it.name}  (${it.id}, checked ${it.checked})`);
    for (const c of changed) console.log(`   ${c.d === "missing" ? "MISSING " : "changed " + c.d}  ${c.f}`);
  }
}
console.log(stale ? `\n${stale} of ${items.length} need a look. Update the words and screenshots, then the checked date.` : `All ${items.length} guide articles and policies are up to date.`);
process.exit(stale ? 1 : 0);
