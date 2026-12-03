"use client";

import { useEffect, useRef, useState } from "react";
import type { Talk } from "@/lib/talk";
import Mascot, { type Costume } from "./Mascot";
import { CheckIcon, ClockIcon, CloseIcon, SparkIcon } from "./Icons";

// Practice a conversation: pick a scenario, then pick how the other person acts.
// Chirp plays that person in the chat, then coaches you afterwards.
interface Scenario {
  id: string;
  emoji: string;
  tint: string;
  title: string;
  text: string;
  role: string;
  skill: string;
  goal: string;
}

const SCENARIOS: Scenario[] = [
  { id: "ask-parent", emoji: "🏠", tint: "#FFF8DC", title: "Ask family for something", text: "A ride, a favor, more space or help with a plan.", role: "my parent or family member", skill: "DEAR MAN", goal: "ask someone in my family for something I want" },
  { id: "say-no", emoji: "✋", tint: "#FFEAF1", title: "Say no to a friend", text: "Turn down a plan without losing the friendship.", role: "my friend", skill: "DEAR MAN + GIVE", goal: "say no to a friend's request and keep the friendship" },
  { id: "teacher", emoji: "📝", tint: "#E8F1FF", title: "Talk to a teacher", text: "Ask about a grade, a deadline or extra help.", role: "my teacher or instructor", skill: "DEAR MAN", goal: "ask my teacher about a grade or for more time on an assignment" },
  { id: "boundary", emoji: "🧱", tint: "#E6F7EE", title: "Set a boundary", text: "With a sibling, roommate or classmate.", role: "my sibling", skill: "FAST", goal: "set a clear boundary with my sibling" },
  { id: "apologize", emoji: "💛", tint: "#F1EAFF", title: "Make a repair", text: "Apologize after a fight and reconnect.", role: "my friend", skill: "GIVE", goal: "apologize to a friend after a fight" },
  { id: "work", emoji: "💼", tint: "#FFF8DC", title: "Ask a boss or coach", text: "Ask for time off or a schedule change.", role: "my manager", skill: "DEAR MAN", goal: "ask my manager or coach for time off" },
];

const CHARACTERS: { id: string; name: string; text: string; costume: Costume; tint: string; how: string }[] = [
  { id: "easy", name: "Easygoing", text: "Listens and is mostly open.", costume: "flower", tint: "#E6F7EE", how: "is friendly and fairly open" },
  { id: "busy", name: "Busy", text: "Distracted. You'll need to be clear.", costume: "hat", tint: "#E8F1FF", how: "is busy and distracted, so I need to be clear and keep their attention" },
  { id: "tough", name: "Pushes back", text: "Says no at first. Hold your ground.", costume: "crown", tint: "#FFEAF1", how: "pushes back and says no at first, without being cruel" },
];

// Everyday words for the skill each scenario practices.
const PLAIN_FOCUS: Record<string, string> = {
  "DEAR MAN": "asking clearly for what I need",
  "DEAR MAN + GIVE": "asking clearly and keeping the friendship",
  GIVE: "keeping the relationship strong",
  FAST: "standing up for myself kindly",
};

export default function RolePlayPicker({ onClose, onStart, talk = "dbt" }: { onClose: () => void; onStart: (prompt: string) => void; talk?: Talk }) {
  const [sc, setSc] = useState<string>(SCENARIOS[0].id);
  const [ch, setCh] = useState<string>("busy");
  const s = SCENARIOS.find((x) => x.id === sc)!;
  const c = CHARACTERS.find((x) => x.id === ch)!;
  // Screen readers and keyboards: move focus into the dialog, Escape closes it.
  const closeRef = useRef<HTMLButtonElement>(null);
  useEffect(() => {
    closeRef.current?.focus();
    const k = (e: KeyboardEvent) => e.key === "Escape" && onClose();
    window.addEventListener("keydown", k);
    return () => window.removeEventListener("keydown", k);
  }, [onClose]);

  const start = () =>
    onStart(
      `Let's role-play so I can practice ${talk === "everyday" ? PLAIN_FOCUS[s.skill] ?? s.skill : s.skill}. I want to ${s.goal}. You play ${s.role}, who ${c.how}. Stay in character and keep your replies short. Start by setting the scene in one line. When I say "stop", step out of character and coach me: one thing I did well and one thing to try next time.`,
    );

  return (
    <div className="fixed inset-0 z-[60] flex items-end justify-center bg-ink/40 sm:items-center sm:p-4" onClick={onClose}>
      <div role="dialog" aria-modal="true" aria-labelledby="rp-h" onClick={(e) => e.stopPropagation()} className="max-h-[92dvh] w-full max-w-3xl overflow-y-auto rounded-t-[26px] bg-white p-5 sm:rounded-[26px] sm:p-7">
        <div className="flex items-start justify-between gap-3">
          <div>
            <p className="chip bg-p-lilac text-purple">Practice a conversation</p>
            <h2 id="rp-h" className="mt-2 font-display text-2xl font-extrabold leading-tight">
              Choose a scenario
            </h2>
          </div>
          <button ref={closeRef} onClick={onClose} aria-label="Close" className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-hair">
            <CloseIcon className="h-5 w-5" />
          </button>
        </div>

        <div className="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3" role="radiogroup" aria-label="Scenario">
          {SCENARIOS.map((x) => {
            const on = x.id === sc;
            return (
              <button
                key={x.id}
                role="radio"
                aria-checked={on}
                onClick={() => setSc(x.id)}
                className={`relative flex flex-col rounded-[18px] border-2 p-3 text-left ${on ? "border-yellow" : "border-transparent"}`}
                style={{ background: x.tint }}
              >
                {on && (
                  <span className="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-yellow">
                    <CheckIcon className="h-4 w-4" />
                  </span>
                )}
                <span className="text-3xl" aria-hidden>
                  {x.emoji}
                </span>
                <span className="mt-1 font-extrabold leading-tight">{x.title}</span>
                <span className="mt-0.5 text-xs text-soft">{x.text}</span>
              </button>
            );
          })}
        </div>

        <h3 className="mt-6 text-center font-display text-xl font-extrabold">Choose your character</h3>
        <p className="text-center text-sm text-soft">Chirp plays {s.role}. Pick how they act.</p>
        <div className="mt-3 grid grid-cols-3 gap-2.5" role="radiogroup" aria-label="Character">
          {CHARACTERS.map((x) => {
            const on = x.id === ch;
            return (
              <button
                key={x.id}
                role="radio"
                aria-checked={on}
                onClick={() => setCh(x.id)}
                className={`relative flex flex-col items-center rounded-[20px] border-2 px-2 pb-3 pt-4 text-center ${on ? "border-purple bg-p-lilac" : "border-transparent"}`}
                style={on ? undefined : { background: x.tint }}
              >
                {on && (
                  <span className="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-purple text-white">
                    <CheckIcon className="h-4 w-4" />
                  </span>
                )}
                <Mascot size={72} costume={x.costume} />
                <span className={`mt-2 font-display text-lg font-extrabold leading-tight ${on ? "text-purple" : ""}`}>{x.name}</span>
                <span className="mt-0.5 text-xs text-soft">{x.text}</span>
              </button>
            );
          })}
        </div>

        <div className="mt-6 flex flex-col gap-3 rounded-[20px] border border-hair p-3 sm:flex-row sm:items-center">
          <div className="flex flex-1 flex-wrap gap-x-5 gap-y-2 px-1 text-sm">
            <span className="flex items-center gap-2">
              <ClockIcon className="h-5 w-5 text-soft" />
              <span>
                <span className="block text-xs text-soft">Time</span>
                <span className="font-bold">5–10 min</span>
              </span>
            </span>
            <span className="flex items-center gap-2">
              <SparkIcon className="h-5 w-5 text-soft" />
              <span>
                <span className="block text-xs text-soft">Skill focus</span>
                <span className="font-bold">{talk === "everyday" ? (PLAIN_FOCUS[s.skill] ?? s.skill).replace(/^./, (c) => c.toUpperCase()).replace(" I need", " you need").replace("myself", "yourself") : s.skill}</span>
              </span>
            </span>
          </div>
          <button onClick={start} className="btn btn-primary sm:!w-auto">
            Start practice
          </button>
        </div>
        <p className="mt-3 text-center text-xs text-soft">Say &ldquo;stop&rdquo; any time to get coaching. Nothing is saved.</p>
      </div>
    </div>
  );
}
