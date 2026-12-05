"use client";

import { useEffect, useState } from "react";
import { loadProfile, updateProfile } from "@/lib/profile";
import { QuestionIcon } from "./Icons";

// Helper: a switch that is always at the bottom right. When on, a small outlined tip card
// explains one thing at a time, highlights it in purple and offers Back and Next.
// The choice is remembered on this device.
interface Tip {
  target: string; // data-help value(s), first visible one wins, comma separated
  title: string;
  text: string;
}

const PAGE_TIPS: [string, Tip[]][] = [
  [
    "/lobby",
    [
      { target: "ask", title: "Ask Chirp", text: "Type what's going on, in your own words. Chirp listens and suggests skills that fit." },
      { target: "plan", title: "Today's plan", text: "Four small steps. Each circle turns into a green check when you do it." },
      { target: "shortcuts", title: "Quick starts", text: "Jump straight into a calming tool, a chain analysis or a practice talk." },
      { target: "tools", title: "Tools", text: "Hands-on exercises, sorted by what you need. Most take under five minutes." },
    ],
  ],
  [
    "/chat",
    [
      { target: "chat-talk", title: "Plain or DBT", text: "Plain talk keeps Chirp's words simple and friendly. DBT terms use real skill names, like TIPP, so you learn them as you go." },
      { target: "chat-start", title: "Pick a way to start", text: "Talk it through, or practice a hard conversation with Chirp playing the other person." },
      { target: "chat-input", title: "Type here", text: "Chirp is an AI guide, not a therapist. Nothing is saved after you leave." },
      { target: "chat-help", title: "Help while you chat", text: "Skills Chirp suggests show up here. Tap one to open its card." },
    ],
  ],
  [
    "/tools",
    [
      { target: "filters", title: "Filter tools", text: "Pick what you need right now, like calming down or working with a feeling." },
      { target: "tool-grid", title: "Open a tool", text: "Tap any card to start. You can stop any time." },
    ],
  ],
  [
    "/skills",
    [
      { target: "modules", title: "Four skill groups", text: "Each color is one group of DBT skills. Tap a group to see only those." },
      { target: "skill-grid", title: "Skill cards", text: "Open a card, then flip it for the steps. Mark it practiced to fill your bingo card." },
    ],
  ],
  [
    "/progress",
    [
      { target: "stats", title: "Your numbers", text: "Everything you've practiced. It stays on this device only." },
      { target: "bingo", title: "Skills bingo", text: "Practice a skill to fill its square. Five in a row is a bingo." },
    ],
  ],
];

const COMMON: Tip[] = [
  { target: "nav,menu", title: "Find your way", text: "Everything in Chirp is in this menu." },
  { target: "help-now-desk,help-now", title: "Help now", text: "Free help from real people, any time. Use it if you feel unsafe." },
  { target: "exit-desk,exit", title: "Quick exit", text: "Leaves Chirp right away and clears this chat." },
];

const KEY = "chirp.helper.step";

function findTarget(t: Tip): HTMLElement | null {
  for (const id of t.target.split(",")) {
    const els = document.querySelectorAll<HTMLElement>(`[data-help="${id}"]`);
    for (const el of els) if (el.offsetParent !== null || el.getClientRects().length) return el;
  }
  return null;
}

export default function Helper({ path, lifted }: { path: string; lifted: boolean }) {
  const [on, setOn] = useState(false);
  const [i, setI] = useState(0);
  const [tips, setTips] = useState<Tip[]>([]);
  const [top, setTop] = useState(false);

  useEffect(() => {
    setOn(!!loadProfile().helper);
  }, []);

  // Build the tips that exist on this page.
  useEffect(() => {
    if (!on) return;
    const page = PAGE_TIPS.find(([p]) => path === p || path.startsWith(`${p}/`))?.[1] ?? [];
    const t = setTimeout(() => {
      const list = [...page, ...COMMON].filter((x) => findTarget(x));
      setTips(list);
      let start = 0;
      try {
        const saved = JSON.parse(sessionStorage.getItem(KEY) || "{}");
        if (saved.path === path) start = Math.min(saved.i ?? 0, list.length - 1);
      } catch {}
      setI(Math.max(0, start));
    }, 150);
    return () => clearTimeout(t);
  }, [on, path]);

  // Highlight the current target.
  useEffect(() => {
    if (!on || !tips[i]) return;
    const el = findTarget(tips[i]);
    if (!el) return;
    el.classList.add("help-target");
    el.scrollIntoView({ block: "center", behavior: "auto" });
    const r = el.getBoundingClientRect();
    setTop(r.bottom > window.innerHeight - 260);
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ path, i }));
    } catch {}
    return () => el.classList.remove("help-target");
  }, [on, tips, i, path]);

  const toggle = () => {
    const next = !on;
    setOn(next);
    updateProfile({ helper: next });
  };

  const tip = tips[i];
  const base = lifted ? "bottom-[5.5rem] md:bottom-5" : "bottom-24 md:bottom-5";

  return (
    <aside className="print:hidden" aria-label="Helper tips">
      {on && tip && (
        <div
          role="status"
          aria-live="polite"
          className={`fixed right-3 z-50 w-[min(20rem,calc(100vw-1.5rem))] rounded-2xl border-2 border-purple bg-white p-4 shadow-[0_8px_30px_rgba(20,18,31,0.16)] md:right-5 ${
            top ? "top-[4.5rem] md:top-5" : lifted ? "bottom-[9.5rem] md:bottom-[4.75rem]" : "bottom-[10rem] md:bottom-[4.75rem]"
          }`}
        >
          <p className="text-xs font-extrabold text-purple">
            Tip {i + 1} of {tips.length}
          </p>
          <p className="mt-0.5 font-display text-lg font-extrabold leading-tight">{tip.title}</p>
          <p className="mt-1 text-[0.95rem] text-soft">{tip.text}</p>
          <div className="mt-3 flex gap-2">
            <button onClick={() => setI((x) => Math.max(0, x - 1))} disabled={i === 0} className="btn btn-secondary !min-h-10 !w-auto flex-1 !py-1.5 text-sm">
              Back
            </button>
            {i < tips.length - 1 ? (
              <button onClick={() => setI((x) => x + 1)} className="btn btn-primary !min-h-10 !w-auto flex-1 !py-1.5 text-sm">
                Next
              </button>
            ) : (
              <button onClick={toggle} className="btn btn-primary !min-h-10 !w-auto flex-1 !py-1.5 text-sm">
                Done
              </button>
            )}
          </div>
        </div>
      )}

      <button
        role="switch"
        aria-checked={on}
        onClick={toggle}
        aria-label="Helper tips"
        className={`fixed right-3 z-50 flex h-11 min-w-11 items-center justify-center gap-2 rounded-full border px-2.5 md:pl-3 md:pr-2 ${on ? "bg-p-lilac" : "bg-white"} text-sm font-extrabold shadow-[0_6px_20px_rgba(20,18,31,0.12)] md:right-5 ${base} ${on ? "border-purple text-purple" : "border-hair text-ink"}`}
      >
        <QuestionIcon className="h-5 w-5" />
        <span className="hidden md:inline">Helper</span>
        <span className={`hidden h-6 w-10 md:flex items-center rounded-full p-0.5 ${on ? "justify-end bg-purple" : "justify-start bg-[#d9d6ce]"}`}>
          <span className="h-5 w-5 rounded-full bg-white" />
        </span>
      </button>
    </aside>
  );
}
