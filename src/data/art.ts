// Chirp colour system and generated gradient art.
// Every module and section has its own colour family. Art is drawn in code (CSS gradients
// plus a light SVG motif), so it costs nothing and weighs almost nothing.

export type ThemeKey =
  | "mindfulness"
  | "distress"
  | "emotion"
  | "relationships"
  | "learn"
  | "meditate"
  | "joy"
  | "help"
  | "today"
  | "progress"
  | "practice";

export type Motif = "ripples" | "waves" | "blobs" | "rings" | "lines" | "stars" | "rays" | "sun" | "grid";

export interface Theme {
  name: string;
  /** deep, mid, bright, light. The deep stop sits behind text (white text passes AA on it). */
  stops: [string, string, string, string];
  /** accent for text, pills, bars and badges (white text passes AA, and it passes AA on white). */
  solid: string;
  /** pastel block colour (dark text on it). */
  tint: string;
  /** big friendly emoji used as the section's picture. */
  emoji: string;
  motif: Motif;
}

// Brief palette: pastel set (yellow, lilac, blush, sky, mint) with one saturated accent per section.
export const THEMES: Record<ThemeKey, Theme> = {
  mindfulness: { name: "Mindfulness", stops: ["#1B2F7A", "#2563EB", "#6EA0FF", "#E8F1FF"], solid: "#2563EB", tint: "#E8F1FF", emoji: "🧘", motif: "ripples" },
  distress: { name: "Distress Tolerance", stops: ["#5C0F2B", "#C81E4A", "#FF527B", "#FFD3DF"], solid: "#C81E4A", tint: "#FFEAF1", emoji: "🌊", motif: "waves" },
  emotion: { name: "Emotion Regulation", stops: ["#2D1470", "#7B3FF2", "#A97BFF", "#F1EAFF"], solid: "#7B3FF2", tint: "#F1EAFF", emoji: "🌈", motif: "blobs" },
  relationships: { name: "Relationships", stops: ["#0B3D27", "#0F7A47", "#1FB26B", "#C9F2DC"], solid: "#0F7A47", tint: "#E6F7EE", emoji: "🤝", motif: "rings" },
  learn: { name: "Learn", stops: ["#3D2E00", "#8A6A00", "#FFCD05", "#FFF1B8"], solid: "#8A6A00", tint: "#FFF8DC", emoji: "📚", motif: "lines" },
  meditate: { name: "Meditate", stops: ["#1E1650", "#5B3FD9", "#8F7BFF", "#E4DEFF"], solid: "#5B3FD9", tint: "#F1EAFF", emoji: "🌙", motif: "stars" },
  joy: { name: "Joy", stops: ["#4A2600", "#B35C00", "#FFB020", "#FFE9B8"], solid: "#B35C00", tint: "#FFF8DC", emoji: "☀️", motif: "rays" },
  help: { name: "Help", stops: ["#5C0F2B", "#C81E4A", "#FF527B", "#FFD3DF"], solid: "#C81E4A", tint: "#FFEAF1", emoji: "🛟", motif: "rings" },
  today: { name: "Today", stops: ["#14121F", "#2A2638", "#7B3FF2", "#FFCD05"], solid: "#14121F", tint: "#FFF8DC", emoji: "🐦", motif: "sun" },
  progress: { name: "Progress", stops: ["#0B3D27", "#0F7A47", "#1FB26B", "#E6F7EE"], solid: "#0F7A47", tint: "#E6F7EE", emoji: "🏆", motif: "grid" },
  practice: { name: "Practice", stops: ["#0F2E5C", "#2563EB", "#6EA0FF", "#E8F1FF"], solid: "#2563EB", tint: "#E8F1FF", emoji: "🧰", motif: "waves" },
};

/** Page -> theme. */
export const ART = {
  today: "today",
  welcome: "today",
  skills: "mindfulness",
  learn: "learn",
  meditate: "meditate",
  practice: "practice",
  progress: "progress",
  help: "help",
  faq: "learn",
  joy: "joy",
  mindful: "mindfulness",
  mood: "emotion",
} as const satisfies Record<string, ThemeKey>;

export const MODULE_THEME: Record<string, ThemeKey> = {
  mindfulness: "mindfulness",
  "distress-tolerance": "distress",
  "emotion-regulation": "emotion",
  interpersonal: "relationships",
};

export const SECTION_THEME: Record<string, ThemeKey> = {
  Foundations: "learn",
  Mindfulness: "mindfulness",
  "Distress Tolerance": "distress",
  "Emotion Regulation": "emotion",
  Relationships: "relationships",
  "Everyday Life": "joy",
  "Skill Guides": "learn",
};

export const moduleTheme = (id: string): Theme => THEMES[MODULE_THEME[id] ?? "learn"];
export const sectionTheme = (name: string): Theme => THEMES[SECTION_THEME[name] ?? "learn"];

/** Small deterministic hash so each card gets its own, stable composition. */
export function hash(s: string): number {
  let h = 2166136261;
  for (let i = 0; i < s.length; i++) h = Math.imul(h ^ s.charCodeAt(i), 16777619);
  return h >>> 0;
}

/** Flat colour block (the design is flat: no decorative gradients). */
export function gradientCss(key: ThemeKey, seed = ""): string {
  void seed;
  const mid = THEMES[key].stops[1];
  return `linear-gradient(${mid}, ${mid})`;
}

/** Gradient from the theme's deep colour up to clear, to sit behind white text. */
export const scrimCss = (key: ThemeKey) => {
  const deep = THEMES[key].stops[0];
  return `linear-gradient(to top, ${deep} 0%, ${deep}cc 30%, ${deep}00 75%)`;
};

/** The owner's photos (lakes, mountains, sky reflections, rain ripples), grouped by theme. */
export const PHOTOS: Record<ThemeKey, number[]> = {
  mindfulness: [36, 37, 38, 39, 40, 2, 4],
  distress: [33, 34, 35, 29, 41, 1],
  emotion: [6, 8, 24, 11, 13, 1],
  relationships: [30, 31, 32, 22, 23, 16],
  learn: [7, 14, 15, 21, 25, 12, 9, 10],
  meditate: [3, 5, 17, 18, 2, 4],
  joy: [42, 28, 26, 27],
  help: [1, 41],
  today: [42, 15, 3, 7, 12, 26, 30, 5, 19, 24, 28],
  progress: [19, 20, 27],
  practice: [37, 31, 16, 10],
};

export const MEDITATION_PHOTO: Record<string, number> = {
  arrive: 42,
  "breathing-space": 5,
  "wise-mind-lake": 15,
  "leaves-on-a-stream": 31,
  "body-scan": 18,
  "urge-surfing": 1,
  "kindness-for-you": 33,
  "safe-place": 32,
  "sleep-wind-down": 3,
};

export const photoSrc = (n: number, small = false) => `/photos/p${n}${small ? "-sm" : ""}.webp`;
export const pickPhoto = (key: ThemeKey, seed = "") => {
  const pool = PHOTOS[key];
  return pool[hash(seed + key) % pool.length];
};

/** Theme for an article: skill guides take their skill's module colour, others their section's. */
export const articleTheme = (a: { section: string; module?: string }): ThemeKey =>
  (a.module && MODULE_THEME[a.module]) || SECTION_THEME[a.section] || "learn";
