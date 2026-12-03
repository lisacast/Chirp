"use client";

import { artEmoji } from "./Art";

import { MODULE_THEME, THEMES } from "@/data/art";
import { useEffect, useState } from "react";
import { getModule, type Skill } from "@/data/skills";
import { markPracticed } from "@/lib/profile";
import { PLAIN_NAMES, type Talk } from "@/lib/talk";

interface Props {
  skill: Skill;
  onBack?: () => void;
  backLabel?: string;
  onNext?: () => void;
}

// Skill flashcard from the spec: name on the front, description on the back,
// tap to flip, with "← Chat" and "Next →" on the back.
export default function Flashcard({
  skill,
  onBack,
  backLabel = "← Chat",
  onNext,
  talk = "dbt",
}: Props & { talk?: Talk }) {
  // Everyday words: lead with a friendly name and keep the DBT name small.
  const plain = talk === "everyday" ? PLAIN_NAMES[skill.id] : undefined;
  const [flipped, setFlipped] = useState(false);
  const [done, setDone] = useState(false);
  const mod = getModule(skill.module);

  useEffect(() => {
    setFlipped(false);
    setDone(false);
  }, [skill.id]);

  return (
    <div className="flex flex-col gap-4">
      <div className="flip h-[26rem] w-full">
        <div className={`flip-inner ${flipped ? "flipped" : ""}`}>
          <button
            type="button"
            onClick={() => setFlipped(true)}
            className="flip-face flip-front flex flex-col items-center justify-center rounded-[26px] p-6 text-center"
            style={{ background: THEMES[MODULE_THEME[mod.id]].tint }}
            aria-label={`${skill.name}. Tap to flip.`}
            aria-hidden={flipped}
            tabIndex={flipped ? -1 : 0}
          >
            <span className="chip bg-white" style={{ color: mod.color }}>
              {plain ? "Skill card" : mod.name}
            </span>
            <span className="mt-4 flex h-24 w-24 items-center justify-center rounded-[26px] bg-white text-6xl" aria-hidden>
              {artEmoji(MODULE_THEME[mod.id], skill.id)}
            </span>
            <span className="mt-4 font-display text-3xl font-extrabold leading-tight">{plain ?? skill.name}</span>
            <span className="mt-2 text-lg text-soft">&ldquo;{skill.tagline}&rdquo;</span>
            <span className="chip mt-6 h-9 bg-white px-4 text-sm text-ink">Tap to flip ↻</span>
          </button>

          <div
            className="flip-face flip-back flex flex-col overflow-y-auto rounded-[26px] border-2 p-5" style={{ borderColor: mod.color, background: "#fff" }}
            aria-hidden={!flipped}
          >
            <button
              type="button"
              onClick={() => setFlipped(false)}
              className="chip self-end h-8 border border-hair px-3 text-sm"
              tabIndex={flipped ? 0 : -1}
            >
              Flip back
            </button>
            <h3 className="font-display text-2xl font-extrabold" style={{ color: mod.color }}>
              {plain ?? skill.name}
            </h3>
            {plain && <p className="text-xs font-bold text-soft">Skill name: {skill.name}</p>}
            <p className="mt-2">{skill.what}</p>
            <ol className="mt-3 list-decimal space-y-1.5 pl-5 text-[0.95rem]">
              {skill.steps.map((s) => (
                <li key={s}>{s}</li>
              ))}
            </ol>
            <button
              type="button"
              tabIndex={flipped ? 0 : -1}
              onClick={() => {
                markPracticed(skill.id);
                setDone(true);
              }}
              className={`btn mt-auto !min-h-11 text-sm ${done ? "bg-p-mint text-green-ink" : "btn-primary"}`}
            >
              {done
                ? "✓ Nice work! Added to your bingo card."
                : "I practiced this"}
            </button>
          </div>
        </div>
      </div>

      {(onBack || onNext) && (
        <div className="flex gap-3">
          {onBack && (
            <button type="button" onClick={onBack} className="btn btn-outline">
              {backLabel}
            </button>
          )}
          {onNext && (
            <button type="button" onClick={onNext} className="btn btn-primary">
              Next →
            </button>
          )}
        </div>
      )}
    </div>
  );
}
