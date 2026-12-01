"use client";

import { useEffect, useRef, useState } from "react";
import Mascot from "./Mascot";

// A short, looping sample conversation for the welcome page. It shows how a
// chat with Chirp feels without showing the app's real screens or tools.
const SCRIPT: { who: "you" | "chirp"; text: string; skill?: string }[] = [
  { who: "you", text: "my best friend left me on read all day and now I'm spiraling" },
  { who: "chirp", text: "Oof, being left on read by someone you care about really stings. What story is your mind telling you right now?" },
  { who: "you", text: "that she's mad at me and doesn't want to be friends anymore" },
  { who: "chirp", text: "That's a painful thought. Let's sort it out together. What do you know for sure, and what's a guess?" },
  { who: "you", text: "ok... I know she had a game today. the rest is a guess" },
  { who: "chirp", text: "Nice catch! That's a skill called Check the Facts. Want to calm your body for a minute first, then plan a chill text to her?", skill: "Check the Facts" },
  { who: "you", text: "yeah, that actually helps 🙂" },
];

export default function ChatDemo() {
  const [shown, setShown] = useState(0);
  const [typing, setTyping] = useState(false);
  const box = useRef<HTMLDivElement>(null);
  const still = useRef(false);

  useEffect(() => {
    still.current = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (still.current) {
      setShown(SCRIPT.length);
      return;
    }
    let alive = true;
    const timers: ReturnType<typeof setTimeout>[] = [];
    const wait = (ms: number) => new Promise<void>((r) => timers.push(setTimeout(r, ms)));
    (async () => {
      // Only start when the demo scrolls into view.
      await new Promise<void>((resolve) => {
        const io = new IntersectionObserver((es) => {
          if (es.some((e) => e.isIntersecting)) {
            io.disconnect();
            resolve();
          }
        }, { threshold: 0.3 });
        if (box.current) io.observe(box.current);
        else resolve();
      });
      while (alive) {
        for (let i = 0; i < SCRIPT.length && alive; i++) {
          const m = SCRIPT[i];
          setTyping(true);
          await wait(m.who === "chirp" ? 1500 : 900);
          if (!alive) return;
          setTyping(false);
          setShown(i + 1);
          await wait(Math.min(3200, 900 + m.text.length * 28));
        }
        await wait(3500);
        if (alive) setShown(0);
        await wait(600);
      }
    })();
    return () => {
      alive = false;
      timers.forEach(clearTimeout);
    };
  }, []);

  useEffect(() => {
    const el = box.current?.querySelector("[data-scroll]");
    if (el) el.scrollTo({ top: el.scrollHeight, behavior: still.current ? "auto" : "smooth" });
  }, [shown, typing]);

  const next = SCRIPT[shown];

  return (
    <div ref={box} className="mx-auto w-full max-w-[400px] rounded-[34px] border border-hair bg-white p-3 shadow-[0_20px_60px_rgba(20,18,31,0.12)]" aria-label="A sample conversation with Chirp" role="img">
      <div className="flex items-center gap-2 border-b border-hair px-2 pb-2.5 pt-1">
        <span className="flex h-10 w-10 items-center justify-center rounded-full bg-p-yellow">
          <Mascot size={32} />
        </span>
        <span>
          <span className="block font-display font-extrabold leading-tight">Chirp</span>
          <span className="block text-xs text-soft">{typing && next?.who === "chirp" ? "thinking…" : "Here for you"}</span>
        </span>
      </div>
      <div data-scroll className="no-bar h-[380px] space-y-2.5 overflow-y-auto px-1 py-3 text-[0.95rem]">
        {SCRIPT.slice(0, shown).map((m, i) =>
          m.who === "you" ? (
            <div key={i} className="demo-in ml-auto w-fit max-w-[82%] rounded-[18px] rounded-br-md bg-[#FFF1B3] px-3.5 py-2">
              {m.text}
            </div>
          ) : (
            <div key={i} className="demo-in flex items-end gap-2">
              <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-p-yellow">
                <Mascot size={22} />
              </span>
              <div className="max-w-[82%]">
                <div className="rounded-[18px] rounded-bl-md bg-[#F2F1ED] px-3.5 py-2">{m.text}</div>
                {m.skill && <span className="chip mt-1.5 bg-p-lilac text-purple">🃏 {m.skill}</span>}
              </div>
            </div>
          ),
        )}
        {typing && next && (
          <div className={`flex ${next.who === "you" ? "justify-end" : "items-end gap-2"}`}>
            {next.who === "chirp" && (
              <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-p-yellow">
                <Mascot size={22} />
              </span>
            )}
            <span className={`demo-dots rounded-[18px] px-3.5 py-2 ${next.who === "you" ? "bg-[#FFF1B3]" : "bg-[#F2F1ED]"}`}>
              <i />
              <i />
              <i />
            </span>
          </div>
        )}
      </div>
    </div>
  );
}
