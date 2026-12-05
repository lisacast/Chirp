"use client";

import { bingoState } from "@/data/bingo";
import { dayKey, streak, type Profile } from "./profile";

export const MOOD_EMOJI: Record<string, string> = {
  happy: "😄", calm: "😌", loved: "🥰", meh: "😐", tired: "😴", worried: "😟",
  sad: "😢", angry: "😠", stressed: "😣", embarrassed: "😳", numb: "😶", overwhelmed: "🤯",
};

/** Longest run of consecutive active days. */
export function bestStreak(p: Profile): number {
  const days = [...new Set(p.activeDays ?? [])].sort();
  let best = 0;
  let run = 0;
  let prev: Date | null = null;
  for (const k of days) {
    const d = new Date(`${k}T12:00:00`);
    run = prev && Math.round((d.getTime() - prev.getTime()) / 86400000) === 1 ? run + 1 : 1;
    best = Math.max(best, run);
    prev = d;
  }
  return best;
}

export interface Badge {
  id: string;
  name: string;
  desc: string;
  emoji: string;
  tint: string;
  have: number;
  need: number;
}

/** Light bird rewards: badges earned from practice. Nothing leaves the device. */
export function badges(p: Profile): Badge[] {
  const b = bingoState(p.practiced);
  return [
    { id: "first", name: "First step", desc: "Practice your first skill", emoji: "🐣", tint: "#FFF8DC", have: Math.min(1, p.practiced.length), need: 1 },
    { id: "streak3", name: "Steady bird", desc: "Practice 3 days in a row", emoji: "🔥", tint: "#FFEAF1", have: Math.min(3, Math.max(streak(p), bestStreak(p))), need: 3 },
    { id: "explorer", name: "Skill explorer", desc: "Practice 10 different skills", emoji: "🧭", tint: "#E8F1FF", have: Math.min(10, p.practiced.length), need: 10 },
    { id: "calm", name: "Calm collector", desc: "Finish 5 meditations", emoji: "🌙", tint: "#F1EAFF", have: Math.min(5, p.listened?.length ?? 0), need: 5 },
    { id: "reader", name: "Bookworm", desc: "Read 5 articles", emoji: "📚", tint: "#FFF8DC", have: Math.min(5, p.read?.length ?? 0), need: 5 },
    { id: "bingo", name: "Bingo!", desc: "Fill a line on your bingo card", emoji: "🎯", tint: "#E6F7EE", have: Math.min(1, b.lines.length), need: 1 },
    { id: "week", name: "Week of wings", desc: "Practice 7 days in a row", emoji: "🪽", tint: "#E8F1FF", have: Math.min(7, Math.max(streak(p), bestStreak(p))), need: 7 },
    { id: "full", name: "Full nest", desc: "Fill the whole bingo card", emoji: "🪺", tint: "#FFEAF1", have: b.count, need: 25 },
  ];
}

/** The next badge that's closest to done. */
export function nextBadge(p: Profile): Badge | undefined {
  return badges(p)
    .filter((x) => x.have < x.need)
    .sort((a, b) => b.have / b.need - a.have / a.need)[0];
}

/** Last n days as {key, label, active}. */
export function lastDays(p: Profile | null, n: number) {
  return Array.from({ length: n }, (_, i) => {
    const d = new Date();
    d.setDate(d.getDate() - (n - 1 - i));
    const k = dayKey(d);
    return {
      k,
      short: d.toLocaleDateString(undefined, { weekday: "short" }),
      date: d.getDate(),
      active: !!p?.activeDays?.includes(k),
      mood: p?.moods?.[k],
      today: i === n - 1,
    };
  });
}
