// Builds Chirp Pro+ (co-branded organization version) into public/api/plus-assets.php.
// Run: node --experimental-strip-types scripts/plus-build.mjs
// Packs the page CSS/JS, the skill catalog (Chirp skills + recovery skills), crisis keywords,
// fonts, logos and every org config under src/plus/orgs into one PHP file, because SiteGround's
// nginx serves plain .js/.css/.json/.png files directly without checking .htaccess.
import { readFileSync, readdirSync } from "node:fs";
// Shared runtime that fixes short last lines (owner's writing rule), same code as the main site.
const { installTidyText } = await import("../src/lib/tidyText.ts");
// "How Chirp talks" (everyday words or DBT terms): same wording and prompts as the main site.
const { TALK_OPTIONS, TALK_PROMPT, PLAIN_NAMES } = await import("../src/lib/talk.ts");
const { URGENT_PATTERNS, CONCERN_PATTERNS, URGENT_FALLBACK_REPLY } = await import("../src/lib/crisis.ts");

const root = new URL("../", import.meta.url);
const read = (f, enc = "utf8") => readFileSync(new URL(f, root), enc);
const base = JSON.parse(read("src/pro/skills.json"));

// DBT skills for addiction and recovery (Linehan, 2015, Distress Tolerance), described in our own words,
// plus urge surfing (mindfulness-based relapse prevention) and chain analysis.
const RECOVERY = [
  { id: "dialectical-abstinence", module: "recovery", name: "Dialectical Abstinence", tagline: "Never again, and a plan if you slip.", what: "Hold two things at once: commit fully to not using, and if a slip happens, get back up fast without giving up on yourself.", steps: ["Commit to abstinence for a time you can manage: today, this hour, this minute.", "Picture yourself staying clean and sober through the urge.", "Plan ahead for slips: who you will call and what you will do.", "If you slip, stop, get support, and recommit right away. A slip is not a fall."] },
  { id: "clear-mind", module: "recovery", name: "Clear Mind", tagline: "Between addict mind and clean mind.", what: "Notice when you're in addict mind (ruled by urges) or clean mind (thinking you're safe and letting your guard down), and aim for clear mind: sober, and still watchful.", steps: ["Ask: am I in addict mind, clean mind or clear mind right now?", "Name the thoughts that pull you toward using, like 'just once'.", "Stay alert even on good days. Overconfidence is a warning sign.", "Choose one action that keeps you in clear mind."] },
  { id: "community-reinforcement", module: "recovery", name: "Community Reinforcement", tagline: "Make sober life worth it.", what: "Fill your life with people, places and activities that reward recovery, so staying sober pays off more than using.", steps: ["List what using gave you (relief, friends, fun).", "Find a sober way to get each one.", "Spend time with people who support your recovery.", "Notice and enjoy the good things sobriety brings."] },
  { id: "burning-bridges", module: "recovery", name: "Burning Bridges and Building New Ones", tagline: "Close the doors back to using.", what: "Cut off easy ways back to using, and build new images, routines and connections that pull you toward the life you want.", steps: ["Delete numbers, block contacts and avoid places tied to using.", "Get rid of anything you use with.", "Tell someone your plan so it's harder to go back.", "Build a new picture or routine to turn to when urges come."] },
  { id: "alternate-rebellion", module: "recovery", name: "Alternate Rebellion and Adaptive Denial", tagline: "Find a safer way to say 'I'm free'.", what: "When the urge is about boredom or rebellion, rebel in a way that doesn't hurt you. When the urge is strong, tell your mind you want something else instead, for now.", steps: ["Ask what the urge is really for: freedom, excitement, relief?", "Pick a safe way to break the rules, like a wild outfit or a new route home.", "Tell yourself 'not right now, maybe later' to buy time.", "Swap the urge for something else you want: candy, a call, a walk."] },
  { id: "urge-surfing", module: "recovery", name: "Urge Surfing", tagline: "Ride the wave of a craving until it passes.", what: "A mindfulness skill for cravings: instead of fighting or giving in, you notice the urge rise, peak and fall like a wave. Most cravings pass within 20 to 30 minutes.", steps: ["Notice where you feel the craving in your body.", "Rate it from 0 to 10 and breathe slowly.", "Watch it change without acting on it, like a wave.", "Rate it again. Notice that it rose, peaked and is falling."] },
  { id: "chain-analysis", module: "recovery", name: "Chain Analysis", tagline: "Trace what led to a slip or an urge.", what: "Look at what happened, link by link, before an urge or a slip, to find where a skill could break the chain next time.", steps: ["Name the behavior you want to understand.", "Find what made you vulnerable that day (sleep, stress, pain).", "Find the trigger, then each thought, feeling and urge after it.", "Mark where a skill could have broken the chain, and make a plan."] },
];
const skills = {
  modules: [...base.modules, { id: "recovery", name: "Recovery skills", tagline: "DBT skills made for staying clean and sober.", color: "#B45309" }],
  skills: [...base.skills, ...RECOVERY],
};

const toPcre = (r) => `/${r.source}/${r.flags.includes("i") ? "i" : ""}`;
const crisis = { urgent: URGENT_PATTERNS.map(toPcre), concern: CONCERN_PATTERNS.map(toPcre), fallback: URGENT_FALLBACK_REPLY };

const orgs = {};
for (const f of readdirSync(new URL("src/plus/orgs/", root))) {
  if (!f.endsWith(".json")) continue;
  const o = JSON.parse(read(`src/plus/orgs/${f}`));
  const ids = new Set(skills.skills.map((s) => s.id));
  for (const p of o.phases) for (const s of p.skills) if (!ids.has(s)) throw new Error(`${o.id}: unknown skill ${s}`);
  orgs[o.id] = o;
}

const parts = {
  css: read("src/plus/plus.css") + "\n" + read("src/plus/manage.css"),
  js: read("src/plus/plus.js") + "\n" + read("src/plus/track.js"),
  "manage-js": read("src/plus/manage.js"),
  "ov-js": read("src/plus/overview.js"),
  tidy: `(${installTidyText.toString()})();\n`,
  talk: JSON.stringify({ options: TALK_OPTIONS, prompts: TALK_PROMPT, plain: PLAIN_NAMES }),
  skills: JSON.stringify(skills),
  crisis: JSON.stringify(crisis),
  orgs: JSON.stringify(orgs),
  "font-baloo": read("src/plus/fonts/Baloo2.woff2", null).toString("base64"),
  "font-figtree": read("src/plus/fonts/Figtree.woff2", null).toString("base64"),
  "logo-wayout": read("src/plus/logos/salvation-army.png", null).toString("base64"),
};
let php = "<?php\n// Generated by scripts/plus-build.mjs from src/plus/. Do not edit here.\ndefined('CHIRP_PLUS') || exit;\nreturn [\n";
for (const [k, v] of Object.entries(parts)) {
  if (v.includes("\nCHIRP_PLUS_END")) throw new Error("delimiter clash");
  php += `  '${k}' => <<<'CHIRP_PLUS_END'\n${v}\nCHIRP_PLUS_END,\n`;
}
php += "];\n";
const { writeFileSync } = await import("node:fs");
writeFileSync(new URL("public/api/plus-assets.php", root), php);
console.log(`plus-assets.php written: ${skills.skills.length} skills, orgs: ${Object.keys(orgs).join(", ")}, ${Math.round(php.length / 1024)} KB`);
