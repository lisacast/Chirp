// Writes src/pro/skills.json from src/data/skills.ts for Chirp Pro.
// Run: node --experimental-strip-types scripts/pro-skills.mjs
import { writeFileSync } from "node:fs";
const { TALK_OPTIONS, TALK_PROMPT_PRO, PLAIN_NAMES } = await import("../src/lib/talk.ts");
const { SKILLS, MODULES } = await import("../src/data/skills.ts");
const { RECOMMENDED_ORGS } = await import("../src/lib/crisis.ts");
// Extra DBT skills clinicians ask about that the member app doesn't have as cards yet.
// Short descriptions written for Chirp, in our own words.
const EXTRA = [
  { id: "stop", module: "distress-tolerance", name: "STOP", tagline: "Pause before acting on an urge.", what: "A fast brake for moments when an urge is about to take over.", steps: ["Stop: freeze for a moment.", "Take a step back and breathe.", "Observe what is happening inside and around you.", "Proceed mindfully, with your goals in mind."] },
  { id: "tipp", module: "distress-tolerance", name: "TIPP", tagline: "Change body chemistry to come down fast.", what: "Body-based skills for very high arousal, when thinking skills can't get through yet.", steps: ["Temperature: cold water on the face for 30 seconds (check health first).", "Intense exercise for a few minutes.", "Paced breathing, breathing out longer than in.", "Paired muscle relaxation with the out-breath."] },
  { id: "check-the-facts", module: "emotion-regulation", name: "Check the Facts", tagline: "Does the emotion fit the facts?", what: "Compares the emotion and its intensity with what actually happened, to decide whether to act on it or change it.", steps: ["Name the emotion and the event that prompted it.", "Separate facts from interpretations and assumptions.", "Ask whether a threat or catastrophe is really likely.", "Decide whether the emotion and its intensity fit the facts."] },
  { id: "problem-solving", module: "emotion-regulation", name: "Problem Solving", tagline: "When the emotion fits, change the situation.", what: "A step-by-step way to change a situation when the emotion fits the facts.", steps: ["Describe the problem situation.", "Check the facts and set a realistic goal.", "Brainstorm many options, then pick one or two.", "Act, then review how it went."] },
  { id: "abc", module: "emotion-regulation", name: "Accumulate Positives and Build Mastery", tagline: "Build a life with more good in it.", what: "Short-term pleasant events, long-term values-based goals and doing things that build competence, to lower emotional vulnerability.", steps: ["Plan one pleasant event each day.", "Pick one value and one small step toward it.", "Do one thing a day that is a bit hard, to build mastery."] },
  { id: "cope-ahead", module: "emotion-regulation", name: "Cope Ahead", tagline: "Rehearse a hard moment before it comes.", what: "Plans and mentally rehearses coping for a situation that is likely to trigger strong emotions.", steps: ["Describe the situation and the emotions it may bring.", "Choose the skills to use.", "Imagine the situation vividly and rehearse coping well.", "Practice relaxation afterwards."] },
  { id: "validation", module: "interpersonal", name: "Validation", tagline: "Show others, and yourself, that feelings make sense.", what: "Communicating that someone's feelings, thoughts and actions make sense in context, without having to agree.", steps: ["Pay attention and listen.", "Reflect back what you heard.", "Read what is not said out loud.", "Say how it makes sense, given their history or the situation.", "Act with radical genuineness."] },
  { id: "dialectics", module: "interpersonal", name: "Walking the Middle Path", tagline: "Hold two truths at once.", what: "Dialectical thinking and balance between acceptance and change, especially useful in family conflict.", steps: ["Notice all-or-nothing words like always and never.", "Look for what is true on each side.", "Use 'and' instead of 'but'.", "Find a both-and solution."] },
  { id: "behavior-change", module: "interpersonal", name: "Changing Behavior with Reinforcement", tagline: "Reward what you want more of.", what: "Using reinforcement, extinction and shaping to increase wanted behaviors in self or others.", steps: ["Name the behavior you want more of.", "Reinforce it right away when it happens.", "Avoid reinforcing the unwanted behavior.", "Shape with small steps."] },
  { id: "self-validation", module: "emotion-regulation", name: "Self-Validation", tagline: "Treat your own feelings as making sense.", what: "Acknowledging your own emotions and reactions as understandable, to reduce shame and secondary emotions.", steps: ["Notice the feeling without judging it.", "Say what makes it understandable.", "Remind yourself others might feel this too.", "Choose a skill from a place of respect."] },
];
const out = {
  modules: MODULES.map(({ id, name, tagline, color }) => ({ id, name, tagline, color })),
  // Organizations Chirp recommends, plus ones clinicians asked for. Chirp is not affiliated with them.
  orgs: [
    ...RECOMMENDED_ORGS,
    { name: "The Salvation Army", detail: "Recovery programs, shelter, food and family services in your community.", href: "https://www.salvationarmyusa.org", logo: "/logos/salvation-army.png" },
    { name: "Behavioral Tech", detail: "DBT training for clinicians and teams, from introductory to intensive.", href: "https://behavioraltech.org" },
    { name: "DBT-Linehan Board of Certification", detail: "Certification for DBT clinicians and programs, and a directory of certified providers.", href: "https://dbt-lbc.org" },
  ],
  skills: [...SKILLS, ...EXTRA].map(({ id, module, name, tagline, what, steps }) => ({ id, module, name, plain: PLAIN_NAMES[id] ?? name, tagline, what, steps })),
  // "Words for this client": everyday words or DBT terms (same wording as the member app).
  talk: { options: TALK_OPTIONS, prompts: TALK_PROMPT_PRO },
};
writeFileSync(new URL("../src/pro/skills.json", import.meta.url), JSON.stringify(out, null, 1) + "\n");
console.log(`${out.skills.length} skills written`);

// Pack the Chirp Pro page files into one PHP file. SiteGround's nginx serves .css/.js/.json
// files directly (skipping .htaccess), so the files live inside PHP, which only pro.php reads.
import { readFileSync } from "node:fs";
const read = (f) => readFileSync(new URL(`../src/pro/${f}`, import.meta.url), "utf8");
// Shared runtime that fixes short last lines (owner's writing rule), same code as the main site.
const { installTidyText } = await import("../src/lib/tidyText.ts");
const tidy = `(${installTidyText.toString()})();\n`;
const parts = { css: read("pro.css"), js: read("pro.js"), skills: read("skills.json"), tidy, clients: read("clients.js"), sitecss: read("site.css"), site: read("site.js") };
let php = "<?php\n// Generated by scripts/pro-skills.mjs from src/pro/. Do not edit here.\ndefined('CHIRP_PRO') || exit;\nreturn [\n";
for (const [k, v] of Object.entries(parts)) {
  if (v.includes("\nCHIRP_PRO_END")) throw new Error("delimiter clash");
  php += `  '${k}' => <<<'CHIRP_PRO_END'\n${v}\nCHIRP_PRO_END,\n`;
}
php += "];\n";
writeFileSync(new URL("../public/api/pro-assets.php", import.meta.url), php);
console.log("public/api/pro-assets.php written");
