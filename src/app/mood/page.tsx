"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import Shell from "@/components/Shell";
import PageHeader from "@/components/PageHeader";
import Mascot from "@/components/Mascot";
import { dayKey, loadProfile, logToday, markActive, updateProfile } from "@/lib/profile";
import { track } from "@/lib/track";

// Mood check-in, from the "Icon selection" mockup.
const MOODS = [
  { emoji: "😄", label: "happy" },
  { emoji: "😌", label: "calm" },
  { emoji: "🥰", label: "loved" },
  { emoji: "😐", label: "meh" },
  { emoji: "😴", label: "tired" },
  { emoji: "😟", label: "worried" },
  { emoji: "😢", label: "sad" },
  { emoji: "😠", label: "angry" },
  { emoji: "😣", label: "stressed" },
  { emoji: "😳", label: "embarrassed" },
  { emoji: "😶", label: "numb" },
  { emoji: "🤯", label: "overwhelmed" },
];

export default function MoodPage() {
  const router = useRouter();
  const [mood, setMood] = useState<string | null>(null);

  function go(selected: string | null) {
    const moods = { ...(loadProfile().moods ?? {}) };
    if (selected) moods[dayKey()] = selected;
    const keep = Object.keys(moods).sort().slice(-30);
    updateProfile({
      mood: selected ?? undefined,
      moodDate: selected ? new Date().toDateString() : undefined,
      moods: Object.fromEntries(keep.map((k) => [k, moods[k]])),
    });
    if (selected) {
      markActive();
      logToday("mood");
      track("mood", selected);
    } else track("mood_skip");
    router.push("/lobby");
  }

  return (
    <Shell>
      <PageHeader art="emotion" icon={<Mascot size={44} />} title="What's your mood today?" kicker="Pick the one that feels most like you right now." />

      <div
        className="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-4"
        role="radiogroup"
        aria-label="Mood"
      >
        {MOODS.map((m) => (
          <button
            key={m.label}
            role="radio"
            aria-checked={mood === m.label}
            onClick={() => setMood(m.label)}
            className={`flex flex-col items-center rounded-[18px] border-2 py-3 ${
              mood === m.label
                ? "border-purple bg-p-lilac text-purple"
                : "border-hair bg-white hover:border-[#d9d6ce]"
            }`}
          >
            <span className="text-4xl" aria-hidden>
              {m.emoji}
            </span>
            <span className="mt-1 text-sm font-bold capitalize">
              {m.label}
            </span>
          </button>
        ))}
      </div>

      <div className="mt-8 flex flex-col gap-3 sm:flex-row">
        <button
          className="btn btn-primary"
          disabled={!mood}
          onClick={() => go(mood)}
        >
          Use my mood
        </button>
        <button className="btn btn-outline" onClick={() => go(null)}>
          Skip for today
        </button>
      </div>
    </Shell>
  );
}
