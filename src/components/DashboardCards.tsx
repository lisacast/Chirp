"use client";

import Link from "next/link";
import { FlameIcon } from "./Icons";
import { doneToday, streak, type Profile } from "@/lib/profile";
import { bestStreak, lastDays, nextBadge } from "@/lib/rewards";

export const PLAN_KINDS = ["mood", "tool", "skill", "learn"] as const;

/** How many of today's four plan steps are done. */
export function planDone(p: Profile | null) {
  if (!p) return 0;
  return [doneToday(p, "mood"), doneToday(p, "tool"), doneToday(p, "skill"), doneToday(p, "read") || doneToday(p, "meditate")].filter(Boolean).length;
}

export function DailyGoalCard({ profile }: { profile: Profile | null }) {
  const n = planDone(profile);
  const pct = Math.round((n / 4) * 100);
  return (
    <section className="card p-5" aria-labelledby="goal-h">
      <div className="flex items-center gap-2.5">
        <span className="flex h-10 w-10 items-center justify-center rounded-[14px] bg-p-lilac text-xl" aria-hidden>
          🎯
        </span>
        <div>
          <h2 id="goal-h" className="font-extrabold leading-tight">Daily goal</h2>
          <p className="text-xs text-soft">Four small steps a day</p>
        </div>
      </div>
      <p className="mt-4 font-display text-3xl font-extrabold leading-none">
        {pct}% <span className="text-base font-bold text-soft">done</span>
      </p>
      <p className="mt-1 text-sm text-soft">{n === 4 ? "All done for today. Lovely work." : n === 0 ? "Start with a 10-second check-in to get going" : `${4 - n} step${4 - n === 1 ? "" : "s"} left today`}</p>
      <div className="meter mt-3" role="progressbar" aria-label="Daily goal" aria-valuemin={0} aria-valuemax={100} aria-valuenow={pct}>
        <span style={{ width: `${Math.max(pct, 4)}%` }} />
      </div>
    </section>
  );
}

export function StreakCard({ profile }: { profile: Profile | null }) {
  const days = profile ? streak(profile) : 0;
  const best = profile ? bestStreak(profile) : 0;
  const week = lastDays(profile, 7);
  const badge = profile ? nextBadge(profile) : undefined;
  return (
    <section className="card p-5" aria-labelledby="streak-h">
      <div className="flex items-baseline justify-between gap-2">
        <h2 id="streak-h" className="text-sm font-extrabold text-soft">Practice streak</h2>
        {best > 0 && (
          <p className="text-xs font-bold text-soft">
            Best: <span className="text-ink">{best} {best === 1 ? "day" : "days"}</span>
          </p>
        )}
      </div>
      <p className="mt-1 font-display text-3xl font-extrabold leading-none">
        {days} {days === 1 ? "day" : "days"} <span className="text-base font-bold text-soft">in a row</span>
      </p>
      {days === 0 && <p className="mt-1 text-sm text-soft">Practice any skill or tool today to light up your first day.</p>}
      <p className="mt-4 text-sm font-bold">This week</p>
      <ol className="mt-2 grid grid-cols-7 gap-1 text-center">
        {week.map((w) => (
          <li key={w.k} className="flex flex-col items-center gap-1">
            <span
              className={`flex h-9 w-9 items-center justify-center rounded-full text-xs font-extrabold ${
                w.active ? "bg-p-blush text-coral-ink" : w.today ? "border-2 border-dashed border-[#d9d6ce] text-soft" : "bg-page text-soft"
              }`}
              aria-label={`${w.short}${w.active ? ", practiced" : ""}`}
            >
              {w.active ? <FlameIcon className="h-5 w-5" /> : w.date}
            </span>
            <span className="text-[11px] font-semibold text-soft">{w.short.slice(0, 3)}</span>
          </li>
        ))}
      </ol>
      {badge && (
        <Link href="/progress" className="mt-4 flex items-center gap-3 rounded-2xl bg-p-blush p-3 hover:ring-2 hover:ring-coral">
          <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-lg" aria-hidden>
            {badge.emoji}
          </span>
          <span className="min-w-0 text-sm">
            <span className="block text-xs font-bold text-soft">Next badge</span>
            <span className="block font-extrabold leading-tight">
              {badge.name}: {badge.need - badge.have} to go
            </span>
          </span>
        </Link>
      )}
    </section>
  );
}
