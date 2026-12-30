"use client";

import { useState } from "react";
import Shell from "@/components/Shell";
import MemberLink, { MembersChip } from "@/components/MemberLink";
import JoinNudge from "@/components/JoinNudge";
import DailySignup from "@/components/DailySignup";
import BreathScene from "@/components/BreathScene";
import PageHeader from "@/components/PageHeader";
import { ART } from "@/data/art";
import { ChevronIcon, LeafIcon, SunIcon } from "@/components/Icons";
import { TIP_GROUPS } from "@/data/tips";
import { getSkill } from "@/data/skills";
import { markActive } from "@/lib/profile";
import { track } from "@/lib/track";

const PATTERNS = [
  { id: "calm", name: "Calm", desc: "In 4 · Out 6", phases: [["Breathe in", 4], ["Breathe out", 6]] },
  { id: "box", name: "Box", desc: "In 4 · Hold 4 · Out 4 · Hold 4", phases: [["Breathe in", 4], ["Hold", 4], ["Breathe out", 4], ["Hold", 4]] },
  { id: "478", name: "Relax", desc: "In 4 · Hold 7 · Out 8", phases: [["Breathe in", 4], ["Hold", 7], ["Breathe out", 8]] },
] as const;

export default function PracticePage() {
  return (
    <Shell gated={false} width="wide">
      <PageHeader art={ART.practice} kicker="Small habits that make hard days easier" title="Tips & practices" />
      <Breathe />

      <div className="mt-10 grid gap-4 sm:grid-cols-2">
        <MemberLink href="/mindful" className="card flex items-center gap-4 p-5 hover:border-[#d9d6ce]">
          <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-p-sky text-ink">
            <LeafIcon />
          </span>
          <span className="flex-1">
            <span className="block text-lg font-bold text-oxford">Timed mindful exercises<MembersChip /></span>
            <span className="text-sm text-muted">2-minute distraction, 3-minute grounding, 5-minute Wise Mind</span>
          </span>
          <ChevronIcon />
        </MemberLink>
        <MemberLink href="/joy" className="card flex items-center gap-4 p-5 hover:border-[#d9d6ce]">
          <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-sun text-oxford">
            <SunIcon />
          </span>
          <span className="flex-1">
            <span className="block text-lg font-bold text-oxford">Joy finder<MembersChip /></span>
            <span className="text-sm text-muted">Hundreds of ideas for something pleasant to do today</span>
          </span>
          <ChevronIcon />
        </MemberLink>
      </div>

      {TIP_GROUPS.map((g) => (
        <section key={g.name} className="mt-12">
          <h2 className="display border-t border-hair pt-3 text-3xl sm:text-4xl">{g.name}</h2>
          <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {g.tips.map((t, i) => {
              const s = t.skillId ? getSkill(t.skillId) : undefined;
              return (
                <li key={t.title} className="card flex flex-col p-5">
                  <span className="text-2xl font-bold text-red">{String(i + 1).padStart(2, "0")}</span>
                  <span className="mt-1 font-extrabold text-oxford">{t.title}</span>
                  <span className="mt-1 flex-1 text-[0.95rem] text-ink">{t.body}</span>
                  {s && (
                    <MemberLink href={`/skills/${s.id}`} className="mt-3 text-sm font-bold text-blue underline" tag>
                      Skill: {s.name}
                    </MemberLink>
                  )}
                </li>
              );
            })}
          </ul>
        </section>
      ))}
      <DailySignup source="tips" className="mt-12" />
      <JoinNudge title="Want help picking the right skill in the moment?" text="Tell Chirp what's going on and it suggests a skill that fits, then walks you through it step by step. Free for 14 days." />
    </Shell>
  );
}

function Breathe() {
  const [pat, setPat] = useState<(typeof PATTERNS)[number]>(PATTERNS[0]);
  return (
    <section id="breathe" className="scroll-mt-20">
      <div className="mb-3 flex flex-wrap items-center gap-2" role="group" aria-label="Breathing pattern">
        <span className="mr-1 font-display text-xl font-extrabold">Breathe</span>
        {PATTERNS.map((p) => (
          <button key={p.id} onClick={() => setPat(p)} aria-pressed={pat.id === p.id} className={`chip h-10 border px-4 text-sm ${pat.id === p.id ? "border-purple bg-p-lilac text-purple" : "border-hair bg-white"}`}>
            {p.name} <span className="font-semibold text-soft">· {p.desc}</span>
          </button>
        ))}
      </div>
      <BreathScene
        key={pat.id}
        phases={pat.phases.map(([l, n]) => [l, n] as [string, number])}
        style={pat.id === "box" ? "shape" : pat.id === "478" ? "dial" : "wave"}
        seed={`practice-${pat.id}`}
        onStart={() => track("practice", `breathe_${pat.id}`)}
        onDone={() => markActive()}
      />
    </section>
  );
}
