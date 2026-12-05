"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import Shell from "@/components/Shell";
import PageHeader from "@/components/PageHeader";
import { ART } from "@/data/art";
import activities from "@/data/joyous-activities.json";

// "1000 Joyous Activities" list, used for the Increase Positive Emotions skill.
const LIST = activities as string[];

export default function JoyPage() {
  const [idx, setIdx] = useState<number | null>(null);
  useEffect(() => setIdx(Math.floor(Math.random() * LIST.length)), []);

  function another() {
    if (LIST.length < 2) return;
    let n = idx ?? 0;
    while (n === idx) n = Math.floor(Math.random() * LIST.length);
    setIdx(n);
  }

  return (
    <Shell>
      <PageHeader art={ART.joy} title="Joy finder" kicker="Small pleasant moments add up. Here's an idea for today." />
      <div
        className="flex min-h-56 items-center justify-center rounded-[28px] bg-yellow p-8 text-center font-display text-2xl font-extrabold leading-tight sm:text-3xl"
        aria-live="polite"
      >
        {idx !== null ? LIST[idx] : ""}
      </div>
      <div className="mt-8 flex flex-col gap-3 sm:flex-row">
        <button className="btn btn-coral" onClick={another}>
          Show me another
        </button>
        <Link className="btn btn-outline" href="/skills/positive-events">
          Why this helps
        </Link>
      </div>
    </Shell>
  );
}
