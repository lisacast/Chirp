"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { getAccount } from "@/lib/account";
import Mascot from "./Mascot";
import { TrialDays, TrialText } from "./Offer";

// Shown under public articles to visitors who aren't members yet.
export default function JoinNudge({ title = "Practice this skill with Chirp, right when you need it.", text = "Tell Chirp what's going on and get a skill that fits, plus quick tools, a chain analysis guide and daily steps." }: { title?: string; text?: string }) {
  const [show, setShow] = useState(false);
  useEffect(() => {
    let live = true;
    getAccount().then((a) => live && setShow(!a.access));
    return () => {
      live = false;
    };
  }, []);
  if (!show) return null;
  return (
    <aside className="mt-10 flex flex-col items-center gap-4 rounded-[26px] bg-p-lilac p-6 text-center sm:flex-row sm:text-left">
      <Mascot size={88} className="shrink-0" />
      <div className="min-w-0 flex-1">
        <p className="font-display text-xl font-extrabold leading-tight">{title}</p>
        <p className="mt-1 text-soft"><TrialText>{text}</TrialText></p>
        <div className="mt-4 flex flex-col gap-2 sm:flex-row">
          <Link href="/join" className="btn btn-primary sm:!w-auto sm:px-6">
            Start your <TrialDays />-day free trial
          </Link>
          <Link href="/start/" className="btn btn-secondary sm:!w-auto sm:px-6">
            See how Chirp works
          </Link>
        </div>
      </div>
    </aside>
  );
}
