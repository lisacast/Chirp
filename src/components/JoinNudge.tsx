"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { getAccount } from "@/lib/account";
import Mascot from "./Mascot";

// Shown under public articles to visitors who aren't members yet.
export default function JoinNudge() {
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
        <p className="font-display text-xl font-extrabold leading-tight">Practice this skill with Chirp, right when you need it.</p>
        <p className="mt-1 text-soft">Tell Chirp what&apos;s going on and get a skill that fits, plus quick tools, a chain analysis guide and daily steps.</p>
        <Link href="/join" className="btn btn-primary mt-4 sm:!w-auto sm:px-6">
          Start your 14-day free trial
        </Link>
      </div>
    </aside>
  );
}
