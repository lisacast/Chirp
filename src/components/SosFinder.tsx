"use client";

import Link from "next/link";
import { useState } from "react";
import { SOS } from "@/data/tips";
import { getSkill } from "@/data/skills";
import { getMeditation } from "@/data/meditations";
import { track } from "@/lib/track";
import { useMember } from "@/lib/useMember";

export default function SosFinder() {
  const [pick, setPick] = useState<string | null>(null);
  // Members get links into the app. Visitors only get what they can open right now, never a log-in wall.
  const member = useMember() === true;
  const o = SOS.find((s) => s.id === pick);
  const med = o?.listen ? getMeditation(o.listen) : undefined;

  return (
    <section className="rounded-[28px] bg-p-lilac p-5 sm:p-8">
      <p className="chip bg-white text-purple">Right now</p>
      <h2 className="mt-2 text-2xl sm:text-3xl">What&apos;s going on?</h2>
      <p className="mt-1 text-soft">Pick the closest one. You&apos;ll get three quick steps you can try right away.</p>
      <div className="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
        {SOS.map((s) => (
          <button
            key={s.id}
            onClick={() => {
              setPick(s.id);
              track("sos_pick");
              track("sos", s.id);
            }}
            aria-pressed={pick === s.id}
            className={`flex min-h-14 items-center gap-2 rounded-[16px] border-2 px-3 py-3 text-left text-sm font-bold ${
              pick === s.id ? "border-purple bg-white text-purple" : "border-transparent bg-white hover:border-[#d9d6ce]"
            }`}
          >
            <span className="text-xl" aria-hidden>
              {s.emoji}
            </span>
            {s.label}
          </button>
        ))}
      </div>

      {o && (
        <div className="mt-6 rounded-[22px] border-2 border-purple bg-white p-5 text-ink" aria-live="polite">
          <p className="text-lg font-bold text-oxford">{o.intro}</p>
          <ol className="mt-4 space-y-3">
            {o.steps.map((s, i) => (
              <li key={s} className="flex gap-3">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-yellow font-extrabold text-ink">{i + 1}</span>
                <span className="pt-1">{s}</span>
              </li>
            ))}
          </ol>
          <div className="mt-5 flex flex-wrap gap-2">
            <Link href="/practice#breathe" className="rounded-full bg-ink px-4 py-2 text-sm font-bold text-white">
              Breathing pacer
            </Link>
            {member && med && (
              <Link href={`/meditate?play=${med.id}`} className="rounded-full bg-blue px-4 py-2 text-sm font-bold text-white">
                Meditate: {med.title}
              </Link>
            )}
            {member && o.skillIds.map((id) => {
              const sk = getSkill(id);
              return sk ? (
                <Link key={id} href={`/skills/${id}`} className="rounded-full border border-[#d9d6ce] px-4 py-1.5 text-sm font-bold text-oxford hover:bg-sun">
                  {sk.name}
                </Link>
              ) : null;
            })}
            {member ? (
              <Link href="/chat" className="rounded-full bg-red px-4 py-2 text-sm font-bold text-white">
                Talk to Chirp
              </Link>
            ) : (
              <a href="tel:988" className="rounded-full bg-red px-4 py-2 text-sm font-bold text-white">
                Call or text 988
              </a>
            )}
          </div>
        </div>
      )}
    </section>
  );
}
