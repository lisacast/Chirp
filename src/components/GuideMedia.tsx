"use client";

import { useEffect, useRef, useState } from "react";
import type { GuideMedia as Media } from "@/data/guide";

// One help-guide picture: a phone screenshot, a wide desktop screenshot, or a short
// looping animation (muted mp4). Animations respect "reduce motion": they don't
// autoplay, and show a Play button instead.
export default function GuideMedia({ m, eager = false }: { m: Media; eager?: boolean }) {
  const wide = m.src.startsWith("desktop-");
  const frame = wide
    ? "overflow-hidden rounded-[14px] border border-hair bg-white shadow-sm"
    : "mx-auto w-full max-w-[300px] overflow-hidden rounded-[28px] border-[6px] border-ink bg-white shadow-sm";
  return (
    <figure className={wide ? "w-full" : "w-full sm:w-auto"}>
      <div className={frame}>{m.kind === "anim" ? <Anim m={m} /> : <img src={`/guide/${m.src}.webp`} alt={m.alt} loading={eager ? "eager" : "lazy"} className="block h-auto w-full" width={wide ? 1280 : 780} height={wide ? 800 : 1688} />}</div>
      {m.caption && <figcaption className="mt-2 text-center text-sm font-bold text-soft">{m.caption}</figcaption>}
    </figure>
  );
}

function Anim({ m }: { m: Media }) {
  const ref = useRef<HTMLVideoElement>(null);
  const [playing, setPlaying] = useState(false);
  useEffect(() => {
    const v = ref.current;
    if (!v) return;
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) return;
    // Play only while on screen, to save battery and data.
    const io = new IntersectionObserver(([e]) => {
      if (e.isIntersecting) v.play().then(() => setPlaying(true)).catch(() => {});
      else {
        v.pause();
        setPlaying(false);
      }
    }, { threshold: 0.35 });
    io.observe(v);
    return () => io.disconnect();
  }, []);
  function toggle() {
    const v = ref.current;
    if (!v) return;
    if (v.paused) v.play().then(() => setPlaying(true)).catch(() => {});
    else {
      v.pause();
      setPlaying(false);
    }
  }
  return (
    <div className="relative">
      <video
        ref={ref}
        src={`/guide/${m.src}.mp4`}
        poster={`/guide/${m.src}-poster.webp`}
        muted
        loop
        playsInline
        preload="none"
        aria-label={m.alt}
        className="block h-auto w-full"
        width={600}
        height={1298}
      />
      <button
        type="button"
        onClick={toggle}
        aria-pressed={playing}
        className="absolute bottom-3 right-3 flex h-10 items-center gap-1.5 rounded-full bg-ink/85 px-3.5 text-sm font-extrabold text-white"
      >
        {playing ? "❚❚ Pause" : "▶ Play"}
      </button>
    </div>
  );
}
