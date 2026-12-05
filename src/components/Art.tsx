import { hash, THEMES, type ThemeKey } from "@/data/art";

// Section picture: a flat pastel block with a big friendly emoji (the design is flat, no photos).
const POOL: Record<ThemeKey, string[]> = {
  mindfulness: ["🧘", "🌿", "🍃", "👀", "🪷"],
  distress: ["🌊", "🧊", "🫧", "⛈️", "🛶"],
  emotion: ["🌈", "💜", "🎭", "🌤️", "🦋"],
  relationships: ["🤝", "💬", "🫶", "🌻", "🧩"],
  learn: ["📚", "💡", "🧠", "✏️", "🔎"],
  meditate: ["🌙", "✨", "🕯️", "🌌", "🪐"],
  joy: ["☀️", "🎨", "🎵", "🍓", "🎈"],
  help: ["🛟", "📞", "💛"],
  today: ["🐦", "☀️", "🌱"],
  progress: ["🏆", "⭐", "🎯"],
  practice: ["🧰", "🎯", "🪴"],
};

export const artEmoji = (theme: ThemeKey, seed = "") => {
  const pool = POOL[theme] ?? [THEMES[theme].emoji];
  return seed ? pool[hash(seed + theme) % pool.length] : pool[0];
};

export default function Art({
  theme,
  seed = "",
  className = "",
  emoji,
}: {
  theme: ThemeKey;
  seed?: string;
  className?: string;
  emoji?: string;
  /** Unused (kept so older call sites compile). */
  scrim?: boolean;
  motif?: boolean;
  photo?: number;
  priority?: boolean;
  sizes?: string;
}) {
  return (
    <span aria-hidden className={`${className.includes("absolute") ? "" : "relative "}block overflow-hidden ${className}`} style={{ background: THEMES[theme].tint }}>
      <svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid meet" className="absolute inset-0 h-full w-full">
        <text x="50" y="54" fontSize="44" textAnchor="middle" dominantBaseline="middle">
          {emoji ?? artEmoji(theme, seed)}
        </text>
      </svg>
    </span>
  );
}
