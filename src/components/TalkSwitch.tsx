"use client";

import { useEffect, useState } from "react";
import { loadProfile, updateProfile } from "@/lib/profile";
import { TALK_OPTIONS, type Talk } from "@/lib/talk";

/** The member's choice, else their clinician's default, else everyday words. */
export function getTalk(): Talk {
  const p = loadProfile();
  return (p.talk ?? p.talkSuggested) === "dbt" ? "dbt" : "everyday";
}

/** Has the member picked a style themselves yet? */
export function talkChosen(): boolean {
  return loadProfile().talk !== undefined;
}

/** Fetch the default a linked clinician set in Chirp Pro (if any) and keep it on this device. */
export async function syncTalkDefault(): Promise<void> {
  try {
    const r = await fetch("/api/progress.php?action=status", { credentials: "same-origin", cache: "no-store" });
    if (!r.ok) return;
    const d = (await r.json()) as { defaults?: { talk?: Talk; by?: string } | null };
    const t = d.defaults?.talk === "dbt" || d.defaults?.talk === "everyday" ? d.defaults.talk : undefined;
    const before = getTalk();
    const p = loadProfile();
    if (p.talkSuggested === t && p.talkBy === (t ? d.defaults?.by : undefined)) return;
    updateProfile({ talkSuggested: t, talkBy: t ? (d.defaults?.by ?? "").slice(0, 80) : undefined });
    if (getTalk() !== before || !p.talk) window.dispatchEvent(new CustomEvent("chirp:talk", { detail: getTalk() }));
  } catch {}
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
/** First-chat question: shown at the start of a chat until the member picks a style. */
export function TalkStart({ onChange }: { onChange?: (t: Talk) => void }) {
  const [talk, set] = useTalk();
  const [state, setState] = useState<{ chosen: boolean; by?: string; suggested?: Talk } | null>(null);
  useEffect(() => {
    const read = () => {
      const p = loadProfile();
      setState({ chosen: p.talk !== undefined, by: p.talkBy, suggested: p.talkSuggested });
    };
    read();
    window.addEventListener("chirp:talk", read);
    return () => window.removeEventListener("chirp:talk", read);
  }, []);
  if (!state || state.chosen) return null;
  return (
    <section className="mx-auto mt-3 max-w-md rounded-[18px] border-2 border-hair bg-white p-3 text-left" aria-labelledby="talk-start-h" data-help="chat-talk-start">
      <h3 id="talk-start-h" className="font-extrabold leading-tight">How should Chirp talk with you?</h3>
      <div role="group" aria-labelledby="talk-start-h" className="mt-2 grid grid-cols-2 gap-2">
        {TALK_OPTIONS.map((o) => {
          const on = talk === o.id;
          return (
            <button
              key={o.id}
              aria-pressed={on}
              onClick={() => {
                set(o.id);
                onChange?.(o.id);
              }}
              className={`flex flex-col justify-start rounded-[14px] border-2 px-3 py-2 text-left ${on ? "border-purple bg-p-lilac" : "border-hair hover:border-[#d9d6ce]"}`}
            >
              <span className="block font-extrabold leading-tight">{o.label}</span>
              <span className="mt-0.5 block text-xs leading-snug text-soft">{o.id === "dbt" ? "Names like TIPP and DEAR MAN." : "Plain talk, no therapy terms."}</span>
              {state.suggested === o.id && state.by && <span className="mt-1 block text-xs font-bold text-purple">Suggested by {state.by}</span>}
            </button>
          );
        })}
      </div>
      <p className="mt-2 text-xs text-soft">Pick one, or just start typing. You can switch any time at the top of the chat or in Settings.</p>
    </section>
  );
}

export default function TalkSwitch({ variant = "full", onChange }: { variant?: "full" | "compact"; onChange?: (t: Talk) => void }) {
  const [talk, set] = useTalk();
  const pick = (t: Talk) => {
    if (t === talk) return;
    set(t);
    onChange?.(t);
  };

  if (variant === "compact") {
    return (
      <div role="group" aria-label="How Chirp talks" className="flex h-9 shrink-0 items-center rounded-full border border-hair bg-white p-0.5 text-[0.8rem] font-extrabold" data-help="chat-talk">
        {TALK_OPTIONS.map((o) => (
          <button
            key={o.id}
            aria-pressed={talk === o.id}
            aria-label={`${o.label}: ${o.desc}`}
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
    <div role="group" aria-label="How Chirp talks" className="grid gap-2 sm:grid-cols-2">
      {TALK_OPTIONS.map((o) => {
        const on = talk === o.id;
        return (
          <button
            key={o.id}
            aria-pressed={on}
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
