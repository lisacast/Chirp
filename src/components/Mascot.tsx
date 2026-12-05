/* eslint-disable @next/next/no-img-element */

// Chirp, the owner's bird mascot. Simple "costumes" are an emoji worn on the head,
// so the same bird can play different roles (teacher, friend, parent...).
export type Costume = "none" | "grad" | "cap" | "crown" | "headphones" | "hat" | "bow" | "helmet" | "flower";

const COSTUME: Record<Exclude<Costume, "none">, string> = {
  grad: "🎓",
  cap: "🧢",
  crown: "👑",
  headphones: "🎧",
  hat: "🎩",
  bow: "🎀",
  helmet: "⛑️",
  flower: "🌼",
};

export default function Mascot({
  size = 64,
  costume = "none",
  className = "",
  alt = "",
}: {
  size?: number;
  costume?: Costume;
  className?: string;
  alt?: string;
}) {
  const src = size > 128 ? "/mascot-512.png" : size > 64 ? "/mascot-256.png" : "/mascot-128.png";
  return (
    <span className={`relative inline-block shrink-0 ${className}`} style={{ width: size, height: size }} role={alt ? "img" : undefined} aria-label={alt || undefined} aria-hidden={alt ? undefined : true}>
      <img src={src} alt="" width={size} height={size} className="h-full w-full object-contain" draggable={false} />
      {costume !== "none" && (
        <span
          className="absolute leading-none"
          style={{ left: "43%", top: "-4%", transform: "translateX(-50%) rotate(-8deg)", fontSize: size * 0.34 }}
        >
          {COSTUME[costume]}
        </span>
      )}
    </span>
  );
}
