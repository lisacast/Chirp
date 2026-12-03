// Search and AI-assistant metadata shared by the public pages.
import type { Metadata } from "next";

export const SITE_URL = "https://playchirp.com";
export const SITE_NAME = "Chirp";
export const ORG_NAME = "NewPath Innovations";
export const OG_IMAGE = "/og/chirp-og.png";

export const SITE_DESCRIPTION =
  "Chirp is a DBT skills app and friendly coach for ages 13+. Practice emotion regulation, distress tolerance and calmer conversations in small daily steps. Free 14-day trial.";

export const KEYWORDS = [
  "DBT app",
  "DBT skills app",
  "DBT coach",
  "dialectical behavior therapy skills",
  "emotion regulation",
  "distress tolerance",
  "chain analysis",
  "behavior chain analysis",
  "TIPP skill",
  "DEAR MAN",
  "wise mind",
  "radical acceptance",
  "coping skills app",
];

/** Share images (1200x630) for sections that have their own; made by scripts/og/render.js. */
const OG_BY_SECTION: Record<string, { url: string; alt: string }> = {
  "/gift": { url: "/og/chirp-og-gift.png", alt: "Gift Chirp: give someone DBT skills practice" },
  "/groups": { url: "/og/chirp-og-groups.png", alt: "Chirp for groups: cover DBT skills practice for the people you serve" },
  "/learn": { url: "/og/chirp-og-learn.png", alt: "Free, plain-language guides to DBT skills from Chirp" },
};

/** Metadata for one public page: title, description, canonical URL and share card. */
export function pageMeta(path: string, title: string, description: string, extra: Partial<Metadata> = {}): Metadata {
  const url = path === "/" ? "/" : `${path.replace(/\/$/, "")}/`;
  const img = OG_BY_SECTION["/" + path.split("/")[1]] ?? { url: OG_IMAGE, alt: "Chirp, the DBT skills app" };
  return {
    title,
    description,
    alternates: { canonical: url },
    openGraph: { type: "website", url, title, description, siteName: SITE_NAME, locale: "en_US", images: [{ url: img.url, width: 1200, height: 630, alt: img.alt }] },
    twitter: { card: "summary_large_image", title, description, images: [{ url: img.url, alt: img.alt }] },
    ...extra,
  };
}

const ORG = {
  "@type": "Organization",
  "@id": `${SITE_URL}/#org`,
  name: ORG_NAME,
  url: SITE_URL,
  logo: `${SITE_URL}/icon-512.png`,
  email: "support@playchirp.com",
  address: {
    "@type": "PostalAddress",
    streetAddress: "8282 Calvine Road #1080",
    addressLocality: "Sacramento",
    addressRegion: "CA",
    postalCode: "95828",
    addressCountry: "US",
  },
  founder: { "@id": `${SITE_URL}/about/#lisa-davis` },
  brand: { "@type": "Brand", name: SITE_NAME, logo: `${SITE_URL}/icon-512.png` },
};

export const PERSON = {
  "@type": "Person",
  "@id": `${SITE_URL}/about/#lisa-davis`,
  name: "Lisa Davis",
  jobTitle: "Creator of Chirp",
  description: "Founder of NewPath Innovations, a digital therapeutics company, and creator of Chirp, a DBT skills app built since 2016.",
  image: `${SITE_URL}/photos/lisa-davis.webp`,
  url: `${SITE_URL}/about/`,
  worksFor: { "@id": `${SITE_URL}/#org` },
};

const APP = {
  "@type": ["SoftwareApplication", "WebApplication"],
  "@id": `${SITE_URL}/#app`,
  name: SITE_NAME,
  alternateName: ["Chirp DBT app", "PlayChirp"],
  url: SITE_URL,
  description: SITE_DESCRIPTION,
  applicationCategory: "HealthApplication",
  applicationSubCategory: "DBT skills practice",
  operatingSystem: "Any (web app for iPhone, Android and desktop browsers)",
  browserRequirements: "Requires a modern web browser",
  image: `${SITE_URL}${OG_IMAGE}`,
  screenshot: `${SITE_URL}${OG_IMAGE}`,
  inLanguage: "en-US",
  audience: { "@type": "PeopleAudience", suggestedMinAge: 13 },
  publisher: { "@id": `${SITE_URL}/#org` },
  creator: { "@id": `${SITE_URL}/#org` },
  featureList: [
    "Friendly DBT skills coach you can chat with",
    "Behavior chain analysis, step by step",
    "Distress tolerance tools like TIPP and paced breathing",
    "Emotion regulation skills like Check the Facts and Opposite Action",
    "Rehearse hard conversations with DEAR MAN",
    "Flashcards for core skills from all four DBT modules",
    "Guided meditations and daily steps",
    "Crisis lines on every page",
    "No ads, chats never saved",
  ],
  offers: [
    { "@type": "Offer", name: "Monthly", price: "4.99", priceCurrency: "USD", category: "subscription", description: "14-day free trial, then $4.99 a month. Cancel anytime." },
    { "@type": "Offer", name: "Yearly", price: "49.99", priceCurrency: "USD", category: "subscription", description: "14-day free trial, then $49.99 a year. Cancel anytime." },
  ],
};

const WEBSITE = {
  "@type": "WebSite",
  "@id": `${SITE_URL}/#website`,
  url: SITE_URL,
  name: SITE_NAME,
  description: SITE_DESCRIPTION,
  publisher: { "@id": `${SITE_URL}/#org` },
  inLanguage: "en-US",
};

/** Site-wide graph, placed in the root layout. */
export const SITE_GRAPH = { "@context": "https://schema.org", "@graph": [ORG, WEBSITE, APP] };

export function faqGraph(items: { q: string; a: string }[]) {
  return {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    mainEntity: items.map(({ q, a }) => ({ "@type": "Question", name: q, acceptedAnswer: { "@type": "Answer", text: a } })),
  };
}

/** Escapes "<" so JSON-LD can never close its script tag early. */
export function ldJson(data: object) {
  return { __html: JSON.stringify(data).replace(/</g, "\\u003c") };
}
