// "How Chirp talks": plain talk (everyday words, no therapy terms) or DBT terms (skill names and
// acronyms, for people learning DBT and for clinicians who want clients to learn them).
// The same wording is used by Chirp Pro and Pro+ (see scripts/pro-skills.mjs and plus-build.mjs).

export type Talk = "everyday" | "dbt";

export const TALK_OPTIONS: { id: Talk; label: string; short: string; desc: string; example: string }[] = [
  {
    id: "everyday",
    label: "Plain talk",
    short: "Plain",
    desc: "Friendly, everyday words with no therapy terms.",
    example: "“Let’s try something to calm your body down.”",
  },
  {
    id: "dbt",
    label: "DBT terms",
    short: "DBT terms",
    desc: "Uses skill names like TIPP and DEAR MAN, so you learn the language of DBT.",
    example: "“Let’s try TIPP, a distress tolerance skill.”",
  },
];

/** Friendly names for skills, shown instead of DBT names in everyday mode. */
export const PLAIN_NAMES: Record<string, string> = {
  "wise-mind": "Find your calm center",
  observe: "Notice what’s around you",
  describe: "Put it into words",
  participate: "Throw yourself into it",
  "non-judgmental": "Drop the judgments",
  "one-mindfully": "One thing at a time",
  effectively: "Do what works",
  accepts: "Take your mind off it",
  "self-soothe": "Comfort your five senses",
  improve: "Make this moment better",
  "pros-cons": "Weigh it up first",
  comparisons: "See it from a new angle",
  "opposite-action-dt": "Do the opposite of the urge",
  "radical-acceptance": "Accept what you can’t change",
  "turning-the-mind": "Choose acceptance again",
  willingness: "Stay open to the moment",
  "name-emotions": "Name the feeling",
  obstacles: "Spot what keeps you stuck",
  please: "Take care of your body",
  "positive-events": "Add more good moments",
  "mindful-emotions": "Ride the wave of a feeling",
  "opposite-action-er": "Act opposite to the feeling",
  "apply-dt": "Get through the hardest moment",
  "dear-man": "Ask for what you need",
  give: "Keep things good with people",
  fast: "Stand up for yourself",
  stop: "Pause before you act",
  tipp: "Cool your body down fast",
  "check-the-facts": "Does the feeling fit the facts?",
  "problem-solving": "Solve it step by step",
  abc: "Build a life you enjoy",
  "cope-ahead": "Practice for a hard moment",
  validation: "Show you understand",
  dialectics: "Find the middle ground",
  "behavior-change": "Reward what you want more of",
  "self-validation": "Be kind to your own feelings",
  "dialectical-abstinence": "Never again, with a plan for slips",
  "clear-mind": "Stay clear and watchful",
  "community-reinforcement": "Make sober life worth it",
  "burning-bridges": "Close the doors back to using",
  "alternate-rebellion": "Find a safer way to rebel",
  "urge-surfing": "Ride out the craving",
  "chain-analysis": "Trace what led up to it",
};

export const skillLabel = (s: { id: string; name: string }, talk: Talk) => (talk === "everyday" ? PLAIN_NAMES[s.id] ?? s.name : s.name);

/** Extra instructions added to the AI's system prompt for each style. */
export const TALK_PROMPT: Record<Talk, string> = {
  everyday: `Language style: EVERYDAY WORDS (the person chose this in Chirp's settings; it overrides any earlier guidance about naming skills).
- Talk like a caring, down-to-earth friend, not a therapy class. The person doesn't want this to feel like therapy training.
- Don't use DBT jargon in reply or quick_replies: no "DBT", module names (mindfulness module, distress tolerance, emotion regulation, interpersonal effectiveness), acronyms (TIPP, ACCEPTS, IMPROVE, PLEASE, DEAR MAN, GIVE, FAST, STOP) or terms like wise mind, radical acceptance, opposite action, check the facts, validation or chain analysis.
- Describe what to do in plain words instead. Say "Let's try something to calm your body down: splash cold water on your face for 30 seconds" rather than "Let's use the TIPP skill".
- Keep choosing skills from the catalog and returning their ids in skill_ids. The app shows each one with a friendly name.
- If the person asks what something is called, or uses a DBT term themselves, you can name it briefly, then go back to plain words.`,
  dbt: `Language style: DBT TERMS (the person chose this in Chirp's settings: they are learning DBT, or their therapist wants them to learn the terms).
- Name the skill and its module when you suggest it, for example "Let's try TIPP, a distress tolerance skill" or "This is a good moment for DEAR MAN, from interpersonal effectiveness".
- The first time an acronym comes up, briefly say what the letters stand for. Connect what they're doing to DBT ideas such as wise mind, validation and the middle path when it helps.
- Stay warm and plain. Teach the words without lecturing.`,
};

/** Chirp Pro: the clinician picks how words meant for their client are written. */
export const TALK_PROMPT_PRO: Record<Talk, string> = {
  everyday: `Client wording: EVERYDAY WORDS (the clinician's choice for this client).
- Keep talking to the clinician in normal DBT terms.
- Anything written for the client to hear or read (scripts, examples, practice assignments, handout wording) uses plain everyday words with no DBT acronyms or jargon, because this client doesn't want it to feel like therapy training. For example "Let's try something to calm your body down: cold water on your face" rather than "Let's use TIPP".
- When you role-play the client, the client talks in everyday words too.`,
  dbt: `Client wording: DBT TERMS (the clinician's choice for this client).
- The clinician wants this client to become familiar with DBT language.
- In anything written for the client (scripts, examples, practice assignments, handout wording), name the skill and its module and briefly explain acronyms the first time, for example "TIPP (Temperature, Intense exercise, Paced breathing, Paired muscle relaxation)".`,
};
