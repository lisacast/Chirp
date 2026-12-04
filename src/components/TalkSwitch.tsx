"use client";

import { useEffect, useRef, useState } from "react";
import Mascot from "@/components/Mascot";
import { loadProfile, updateProfile } from "@/lib/profile";
import { TALK_OPTIONS, type Talk } from "@/lib/talk";

/** The member's choice, else their clinician's default, else plain talk (everyday words). */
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

/** A line or two on what each style means, shown behind the small info button. */
const TALK_INFO: Record<Talk, string> = {
  everyday: "Simple, friendly words with no therapy terms. Chirp says “Let’s try something to calm your body down.” You don’t need to know DBT.",
  dbt: "Uses DBT skill names, like “Let’s try TIPP, a distress tolerance skill.” Good if you’re learning DBT or your therapist uses it.",
};

/** Ask once, right after sign-up: plain talk (default) or DBT terms. Saved as the member's default. */
export function TalkWelcome() {
  const [show, setShow] = useState(false);
  const [pick, setPick] = useState<Talk>("everyday");
  const [by, setBy] = useState<{ talk: Talk; name: string } | null>(null);
  const [info, setInfo] = useState<Talk | null>(null);
  const saveRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    const p = loadProfile();
    if (p.talk !== undefined || p.talkAsked) return;
    setShow(true);
    syncTalkDefault().then(() => {
      const q = loadProfile();
      if (q.talkSuggested) {
        setPick(q.talkSuggested);
        if (q.talkBy) setBy({ talk: q.talkSuggested, name: q.talkBy });
      }
    });
  }, []);

  useEffect(() => {
    if (!show) return;
    saveRef.current?.focus();
    const k = (e: KeyboardEvent) => e.key === "Escape" && close();
    window.addEventListener("keydown", k);
    return () => window.removeEventListener("keydown", k);
  }, [show]);

  // Closing without choosing keeps plain talk (or a clinician's suggestion) and doesn't ask again.
  function close() {
    updateProfile({ talkAsked: true });
    setShow(false);
  }
  function save() {
    updateProfile({ talkAsked: true });
    setTalk(pick);
    setShow(false);
  }

  if (!show) return null;
  return (
    <div className="fixed inset-0 z-[70] flex items-end justify-center bg-ink/40 sm:items-center sm:p-4">
      <div role="dialog" aria-modal="true" aria-labelledby="talk-welcome-h" className="max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[26px] bg-white p-5 leading-[1.35] sm:rounded-[26px] sm:p-6">
        <div className="flex items-center gap-3">
          <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-p-lilac">
            <Mascot size={46} />
          </span>
          <div className="min-w-0">
            <h2 id="talk-welcome-h" className="font-display text-xl font-extrabold leading-[1.2]">How should Chirp chat with you?</h2>
            <p className="mt-0.5 text-sm text-soft">You can change this any time in Settings.</p>
          </div>
        </div>
        <div role="radiogroup" aria-labelledby="talk-welcome-h" className="mt-4 grid gap-2">
          {TALK_OPTIONS.map((o) => {
            const on = pick === o.id;
            return (
              <div key={o.id} className={`rounded-[18px] border-2 ${on ? "border-purple bg-p-lilac" : "border-hair bg-white"}`}>
                <div className="flex items-center">
                  <button role="radio" aria-checked={on} onClick={() => setPick(o.id)} className="flex min-h-14 flex-1 items-center gap-3 py-2.5 pl-3.5 text-left">
                    <span className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 ${on ? "border-purple" : "border-[#c9c5bb]"}`} aria-hidden>
                      {on && <span className="h-2.5 w-2.5 rounded-full bg-purple" />}
                    </span>
                    <span className="min-w-0">
                      <span className="block font-extrabold leading-[1.2]">
                        {o.label}
                      </span>
                      <span className="block text-sm text-soft">{o.id === "dbt" ? "Skill names like TIPP and DEAR MAN." : "Everyday words, no therapy terms."}</span>
                      {by?.talk === o.id && <span className="block text-xs font-bold text-purple">Suggested by {by.name}</span>}
                    </span>
                  </button>
                  <button
                    aria-expanded={info === o.id}
                    aria-controls={`talk-info-${o.id}`}
                    aria-label={`What ${o.label} means`}
                    onClick={() => setInfo(info === o.id ? null : o.id)}
                    className="mr-1.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                  >
                    <span className={`flex h-6 w-6 items-center justify-center rounded-full border-2 font-serif text-sm font-bold italic ${info === o.id ? "border-purple bg-purple text-white" : "border-[#9b968a] text-soft"}`} aria-hidden>
                      i
                    </span>
                  </button>
                </div>
                {info === o.id && (
                  <p id={`talk-info-${o.id}`} className="mx-3.5 mb-3 rounded-[12px] bg-white px-3 py-2 text-sm">
                    {TALK_INFO[o.id]}
                  </p>
                )}
              </div>
            );
          })}
        </div>
        <div className="mt-4 flex gap-2">
          <button onClick={close} className="btn btn-secondary flex-1">Not now</button>
          <button ref={saveRef} onClick={save} className="btn btn-primary flex-1">Save</button>
        </div>
      </div>
    </div>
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
            {o.id === "everyday" ? "Plain" : "DBT"}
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
