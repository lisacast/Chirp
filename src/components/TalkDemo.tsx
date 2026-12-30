"use client";

import Link from "next/link";
import { useState } from "react";
import Mascot from "./Mascot";
import type { Talk } from "@/lib/talk";

const YOU = "My boss just wrote “we need to talk” and my heart is racing.";
const SAYS: Record<Talk, { label: string; short: string; who: string; reply: string }> = {
  everyday: {
    label: "Plain talk",
    short: "Plain",
    who: "Everyday words, no therapy terms.",
    reply: "Oof, that message would make anyone’s heart race. Let’s slow your body down first: breathe in for 4, then out for 6, a few times. After that, we’ll look at what the message really says.",
  },
  dbt: {
    label: "DBT terms",
    short: "DBT",
    who: "Skill names, for when you’re learning DBT.",
    reply: "That would set off anyone’s alarm. Let’s start with paced breathing, the P in TIPP: in for 4, out for 6. Then we’ll use Check the Facts to look at what the message really says.",
  },
};

/** Shows the two ways Chirp talks, with the same switch members have at the top of the chat. */
export default function TalkDemo({ className = "" }: { className?: string }) {
  const [talk, setTalk] = useState<Talk>("everyday");
  const s = SAYS[talk];
  return (
    <section aria-labelledby="two-ways" className={`grid items-center gap-6 rounded-[32px] bg-p-mint p-5 leading-[1.35] sm:p-10 md:grid-cols-[1fr_1.05fr] ${className}`}>
      <div className="text-center md:text-left">
        <h2 id="two-ways" className="text-[2rem] leading-tight sm:text-[2.6rem]">Plain talk or DBT terms? You choose.</h2>
        <p className="mt-3 text-soft">
          Chirp can chat in plain, everyday words, or use the skill names you’d learn in DBT. The help is the same either way.
        </p>
        <p className="mt-3 text-soft">
          Pick one when you join, then switch any time: tap <b className="text-ink">Plain</b> or <b className="text-ink">DBT</b> at the top of a chat, or change it in Settings.
        </p>
        <Link href="/guide/plain-talk-or-dbt-terms/" className="mt-3 inline-block font-extrabold text-ink underline decoration-2 underline-offset-4">
          See how switching works
        </Link>
      </div>
      <div className="rounded-[26px] bg-white p-4 text-left shadow-sm sm:p-5">
        <div className="flex items-center gap-2 border-b border-hair pb-3">
          <Mascot size={36} />
          <span className="font-display text-lg font-extrabold">Chirp</span>
          <div role="group" aria-label="Try both ways Chirp talks" className="ml-auto flex h-11 shrink-0 items-center rounded-full border border-hair bg-white p-0.5 text-sm font-extrabold">
            {(["everyday", "dbt"] as const).map((t) => (
              <button
                key={t}
                type="button"
                aria-pressed={talk === t}
                aria-label={SAYS[t].label}
                onClick={() => setTalk(t)}
                className={`h-full rounded-full px-4 ${talk === t ? "bg-ink text-white" : "text-soft hover:text-ink"}`}
              >
                {SAYS[t].short}
              </button>
            ))}
          </div>
        </div>
        <p className="ml-auto mt-4 w-fit max-w-[85%] rounded-[18px] rounded-br-md bg-p-yellow px-4 py-2.5">{YOU}</p>
        <div aria-live="polite">
          <p className="mt-3 min-h-[9.5rem] max-w-[92%] rounded-[18px] rounded-bl-md bg-page px-4 py-2.5 sm:min-h-[8rem]">{s.reply}</p>
          <p className="mt-3 text-sm text-soft">
            <b className="text-ink">{s.label}.</b> {s.who}
          </p>
        </div>
      </div>
    </section>
  );
}
