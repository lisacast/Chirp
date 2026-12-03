"use client";

import { useEffect, useState } from "react";
import { loadProfile, updateProfile } from "@/lib/profile";
import { TALK_OPTIONS, type Talk } from "@/lib/talk";

export function getTalk(): Talk {
  return loadProfile().talk === "dbt" ? "dbt" : "everyday";
}

export function setTalk(t: Talk) {
  updateProfile({ talk: t });
  window.dispatchEvent(new CustomEvent("chirp:talk", { detail: t }));
}

/** Current "How Chirp talks" choice, kept in sync across the page. */
export function useTalk(): [Talk, (t: Talk) => void] {
  const [talk, set] = useState<Talk>("everyday");
  useEffect(() => {
    set(getTalk());
    const on = (e: Event) => set((e as CustomEvent<Talk>).detail);
    window.addEventListener("chirp:talk", on);
    return () => window.removeEventListener("chirp:talk", on);
  }, []);
  return [talk, setTalk];
}

/** Two-way switch. "full" = settings card with examples; "compact" = small pill for the chat header. */
export default function TalkSwitch({ variant = "full", onChange }: { variant?: "full" | "compact"; onChange?: (t: Talk) => void }) {
  const [talk, set] = useTalk();
  const pick = (t: Talk) => {
    if (t === talk) return;
    set(t);
    onChange?.(t);
  };

  if (variant === "compact") {
    return (
      <div role="radiogroup" aria-label="How Chirp talks" className="flex h-9 shrink-0 items-center rounded-full border border-hair bg-white p-0.5 text-[0.8rem] font-extrabold" data-help="chat-talk">
        {TALK_OPTIONS.map((o) => (
          <button
            key={o.id}
            role="radio"
            aria-checked={talk === o.id}
            title={o.desc}
            onClick={() => pick(o.id)}
            className={`h-full rounded-full px-2.5 ${talk === o.id ? "bg-ink text-white" : "text-soft hover:text-ink"}`}
          >
            {o.id === "everyday" ? "Everyday" : "DBT"}
          </button>
        ))}
      </div>
    );
  }

  return (
    <div role="radiogroup" aria-label="How Chirp talks" className="grid gap-2 sm:grid-cols-2">
      {TALK_OPTIONS.map((o) => {
        const on = talk === o.id;
        return (
          <button
            key={o.id}
            role="radio"
            aria-checked={on}
            onClick={() => pick(o.id)}
            className={`flex items-start gap-3 rounded-[18px] border-2 p-3.5 text-left ${on ? "border-purple bg-p-lilac" : "border-hair bg-white hover:border-[#d9d6ce]"}`}
          >
            <span className={`mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 ${on ? "border-purple" : "border-[#c9c5bb]"}`} aria-hidden>
              {on && <span className="h-2.5 w-2.5 rounded-full bg-purple" />}
            </span>
            <span className="min-w-0">
              <span className="block font-extrabold leading-tight">{o.label}</span>
              <span className="mt-0.5 block text-sm leading-snug text-soft">{o.desc}</span>
              <span className="mt-1 block text-sm italic leading-snug">{o.example}</span>
            </span>
          </button>
        );
      })}
    </div>
  );
}
