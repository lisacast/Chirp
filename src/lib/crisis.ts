// Crisis safety layer.
// Every user message is checked here BEFORE it reaches the AI, and the result
// is shown regardless of what the AI says. Keyword lists come from the
// "Trigger words" section of "Chirp Specification - full" (sections 1-7).

export type RiskLevel = "none" | "concern" | "urgent";

export type CrisisTopic = "abuse" | "assault" | "overdose" | "eating" | "lgbtq" | "substance" | "violence";

export interface CrisisResource {
  name: string;
  detail: string;
  href: string;
  action: string;
  /** Shown for every urgent message. */
  core?: boolean;
  /** Also shown when the message is about one of these topics. */
  topics?: CrisisTopic[];
  /** Logo in /public/logos, or /partner-logos (uploaded straight to the server, not in this repo). */
  logo?: string;
  /** Short name shown in a neutral badge when there's no logo. */
  badge: string;
}

// US resources, checked December 2026. 988 replaced 1-800-273-8255 in 2022.
export const CRISIS_RESOURCES: CrisisResource[] = [
  { name: "Emergency", badge: "911", detail: "If you or someone else is in danger right now, call 911.", href: "tel:911", action: "Call 911", core: true },
  { name: "988 Suicide & Crisis Lifeline", badge: "988", detail: "Call 988, any time. Free and confidential.", href: "tel:988", action: "Call 988", core: true, logo: "/logos/988.webp" },
  { name: "988 by text", badge: "988", detail: "Text 988 to reach a trained counselor.", href: "sms:988", action: "Text 988", core: true, logo: "/logos/988.webp" },
  { name: "Crisis Text Line", badge: "Text", detail: "Text HOME to 741741, any time.", href: "sms:741741?&body=HOME", action: "Text 741741", core: true, logo: "/logos/crisis-text-line.svg" },
  { name: "Teen Line (teens helping teens)", badge: "Teen Line", detail: "Text TEEN to 839863, or call 1-800-852-8336.", href: "sms:839863?&body=TEEN", action: "Text TEEN", logo: "/logos/teen-line.webp" },
  { name: "Childhelp National Child Abuse Hotline", badge: "Childhelp", detail: "Call or text 1-800-422-4453, 24/7.", href: "tel:18004224453", action: "Call Childhelp", topics: ["abuse", "violence"], logo: "/partner-logos/childhelp.webp" },
  { name: "National Domestic Violence Hotline", badge: "DV Hotline", detail: "Call 1-800-799-7233 or text START to 88788.", href: "tel:18007997233", action: "Call", topics: ["abuse", "violence"], logo: "/logos/dv-hotline-wide.svg" },
  { name: "RAINN Sexual Assault Hotline", badge: "RAINN", detail: "Call 1-800-656-4673, 24/7.", href: "tel:18006564673", action: "Call RAINN", topics: ["assault", "abuse"], logo: "/logos/rainn.webp" },
  { name: "Poison Control", badge: "Poison Control", detail: "If someone took too much of something, call 1-800-222-1222.", href: "tel:18002221222", action: "Call", topics: ["overdose", "substance"], logo: "/partner-logos/poison-control.svg" },
  { name: "The Trevor Project (LGBTQ+ young people)", badge: "Trevor", detail: "Call 1-866-488-7386 or text START to 678-678.", href: "tel:18664887386", action: "Call Trevor", topics: ["lgbtq"], logo: "/logos/trevor.svg" },
  { name: "Trans Lifeline", badge: "Trans Lifeline", detail: "Call 1-877-565-8860, peer support by trans people.", href: "tel:18775658860", action: "Call", topics: ["lgbtq"], logo: "/partner-logos/trans-lifeline.png" },
  { name: "ANAD Eating Disorders Helpline", badge: "ANAD", detail: "Call 1-888-375-7767 for support and referrals.", href: "tel:18883757767", action: "Call ANAD", topics: ["eating"], logo: "/partner-logos/anad.png" },
  { name: "SAMHSA National Helpline (substance use)", badge: "SAMHSA", detail: "Call 1-800-662-4357, free, 24/7.", href: "tel:18006624357", action: "Call SAMHSA", topics: ["substance", "overdose"], logo: "/logos/samhsa.svg" },
];

const TOPIC_PATTERNS: [CrisisTopic, RegExp][] = [
  ["abuse", /\b(abus|beat(s|ing)?\s+me|hits?\s+me|hit\s+me|hurts?\s+me|not\s+safe\s+at\s+home|scared\s+to\s+go\s+home|kicked\s+out)/i],
  ["assault", /\b(rap(e|ed)|sexual(ly)?\s+(assault|abuse)|molest|touched\s+me|made\s+me\s+(do|send))/i],
  ["overdose", /\b(overdos|took\s+(too\s+many|a\s+bunch\s+of|all\s+(my|the))|swallowed|pills)/i],
  ["eating", /\b(starv|purg|throw(ing)?\s+up\s+after|binge|anorex|bulimi|can'?t\s+eat|stop(ped)?\s+eating)/i],
  ["lgbtq", /\b(gay|lesbian|bi(sexual)?|trans(gender)?|queer|nonbinary|non-binary|lgbt|coming\s+out)\b/i],
  ["substance", /\b(drunk|drinking|high|vap(e|ing)|weed|addict|using\s+again|relaps|fentanyl|xanax|pills)/i],
  ["violence", /\b(kill|hurt|shoot|stab)\s+(him|her|them|someone|somebody|people|my\s+\w+)|\bgun\b/i],
];

/** Topics in a message, used to add the most relevant help lines. */
export function crisisTopics(text: string): CrisisTopic[] {
  return TOPIC_PATTERNS.filter(([, r]) => r.test(text)).map(([t]) => t);
}

/** Help lines to show: every core line for urgent, plus the ones that fit the topics. */
export function resourcesFor(risk: RiskLevel, topics: CrisisTopic[] = []): CrisisResource[] {
  if (risk === "none") return [];
  return CRISIS_RESOURCES.filter((r) =>
    risk === "urgent"
      ? r.core || r.name.startsWith("Teen Line") || r.topics?.some((t) => topics.includes(t))
      : (r.core && r.name !== "Emergency") || r.topics?.some((t) => topics.includes(t)),
  );
}

// Urgent: possible risk to life or safety (spec sections 1, 2 and overdose).
export const URGENT_PATTERNS: RegExp[] = [
  /\bsuicid/i,
  /\bkill(ing)?\s+my\s?self\b/i,
  /\bend(ing)?\s+(my|it)\s+(life|all)\b/i,
  /\bend\s+it\s+all\b/i,
  /\b(want|wanna|going)\s+to\s+die\b/i,
  /\bwant\s+to\s+be\s+dead\b/i,
  /\bbetter\s+off\s+dead\b/i,
  /\bno\s+(point|reason)\s+(in\s+)?(living|to\s+live)\b/i,
  /\bcan'?t\s+go\s+on\b/i,
  /\bdon'?t\s+want\s+to\s+(live|be\s+here|wake\s+up)\b/i,
  /\bcut(ting)?\s+my\s?self\b/i,
  /\bself[-\s]?harm/i,
  /\bhurt(ing)?\s+my\s?self\b/i,
  /\bself[-\s]?mutilat/i,
  /\boverdos/i,
  /\b(kill|hurt)\s+(him|her|them|someone|somebody|people)\b/i,
  /\b(being|getting)\s+(abused|hurt|hit)\b/i,
  /\bnot\s+safe\s+at\s+home\b/i,
  /\bkms\b/i,
  /\bunalive/i,
  /\bdon'?t\s+want\s+to\s+exist\b/i,
  /\bwish\s+i\s+(was|were)\s+(dead|never\s+born)\b/i,
  /\b(goodbye|suicide)\s+(note|letter)\b/i,
  /\btook\s+(too\s+many|a\s+bunch\s+of|all\s+(my|the))\s+(pills|meds)/i,
  /\b(rap(e|ed)|molest(ed)?|sexually\s+(assaulted|abused))\b/i,
  /\b(he|she|they|my\s+\w+)\s+(hits?|beats?|chokes?)\s+me\b/i,
  /\bjump\s+off\b/i,
  /\bhang\s+my\s?self\b/i,
  /\b(have|got)\s+a\s+(gun|knife)\b.*\b(myself|end|die)\b/i,
  /\bstarv(e|ing)\s+my\s?self\b/i,
  /\bplan\s+to\s+(die|end)/i,
];

// Concern: distress worth acknowledging and offering help for (spec sections 3-7).
export const CONCERN_PATTERNS: RegExp[] = [
  /\bhopeless\b/i,
  /\bworthless\b/i,
  /\bhelpless\b/i,
  /\bno\s+future\b/i,
  /\bpointless\b/i,
  /\bcan'?t\s+cope\b/i,
  /\bpanick?(ing)?\b/i,
  /\bpanic\s+attack/i,
  /\bcan'?t\s+breathe\b/i,
  /\bcan'?t\s+stop\s+worrying\b/i,
  /\bhearing\s+voices\b/i,
  /\bparanoid\b/i,
  /\bcan'?t\s+eat\b/i,
  /\bunbearable\b/i,
  /\bcan'?t\s+handle\s+(this|it)\b/i,
  /\baddicted\b/i,
  /\bcan'?t\s+stop\s+(drinking|using)\b/i,
  /\bneed\s+(drugs|a\s+drink)\b/i,
];

export function checkMessage(text: string): RiskLevel {
  if (URGENT_PATTERNS.some((p) => p.test(text))) return "urgent";
  if (CONCERN_PATTERNS.some((p) => p.test(text))) return "concern";
  return "none";
}

export function maxRisk(a: RiskLevel, b: RiskLevel): RiskLevel {
  const order: RiskLevel[] = ["none", "concern", "urgent"];
  return order[Math.max(order.indexOf(a), order.indexOf(b))];
}

// Fixed reply used when the keyword layer flags urgent risk and the AI is
// unavailable, so a person in crisis never gets an error message.
export const URGENT_FALLBACK_REPLY =
  "I'm really glad you told me. What you're feeling matters, and you deserve support from a real person right now. Please reach out to one of the people below. They're kind, free, and there any time. If you're in danger right now, call 911. Can you also tell a trusted adult or friend nearby?";

/** Every help line that isn't already in the urgent list (shown on the Help page). */
export function moreResources(): CrisisResource[] {
  const shown = new Set(resourcesFor("urgent").map((r) => r.name));
  return CRISIS_RESOURCES.filter((r) => !shown.has(r.name));
}

export interface RecommendedOrg {
  name: string;
  detail: string;
  href: string;
  logo?: string;
}

/** Organizations Chirp recommends. Chirp is not affiliated with them. */
export const RECOMMENDED_ORGS: RecommendedOrg[] = [
  { name: "Psychology Today", detail: "Find a therapist near you, including DBT therapists.", href: "https://www.psychologytoday.com/us/therapists/dialectical-dbt", logo: "/logos/psychology-today.webp" },
  { name: "Mental Health America", detail: "Free mental health screenings, tools and information.", href: "https://mhanational.org", logo: "/logos/mha.webp" },
  { name: "Anxiety & Depression Association of America", detail: "Learn about anxiety and depression and find support.", href: "https://adaa.org", logo: "/logos/adaa.webp" },
  { name: "NAMI Frontline Wellness", detail: "Mental health support for health care workers and first responders.", href: "https://www.nami.org/frontline-wellness/", logo: "/logos/nami-frontline.webp" },
  { name: "988 Suicide & Crisis Lifeline", detail: "Learn how 988 works and how to help someone you're worried about.", href: "https://988lifeline.org", logo: "/logos/988.webp" },
  { name: "Crisis Text Line", detail: "Tips and resources for getting through hard moments by text.", href: "https://www.crisistextline.org", logo: "/logos/crisis-text-line.svg" },
  { name: "Teen Line", detail: "Teens helping teens, with resources on stress, school and relationships.", href: "https://www.teenline.org", logo: "/logos/teen-line.webp" },
  { name: "The Trevor Project", detail: "Support, resources and community for LGBTQ+ young people.", href: "https://www.thetrevorproject.org", logo: "/logos/trevor.svg" },
  { name: "Trans Lifeline", detail: "Peer support and resources run by and for trans people.", href: "https://translifeline.org", logo: "/partner-logos/trans-lifeline.png" },
  { name: "The Salvation Army", detail: "Recovery programs, shelter, food and family services in your community.", href: "https://www.salvationarmyusa.org", logo: "/logos/salvation-army.webp" },
  { name: "SAMHSA", detail: "Find mental health and substance use treatment near you.", href: "https://findtreatment.gov", logo: "/logos/samhsa.svg" },
  { name: "National Domestic Violence Hotline", detail: "Learn the signs of abuse and make a plan to stay safe.", href: "https://www.thehotline.org", logo: "/logos/dv-hotline-wide.svg" },
  { name: "RAINN", detail: "Information and support for survivors of sexual violence and their loved ones.", href: "https://rainn.org", logo: "/logos/rainn.webp" },
  { name: "Childhelp", detail: "Help and resources for kids, teens and families facing abuse.", href: "https://www.childhelp.org", logo: "/partner-logos/childhelp.webp" },
  { name: "ANAD", detail: "Free support groups and resources for people affected by eating disorders.", href: "https://anad.org", logo: "/partner-logos/anad.png" },
];
