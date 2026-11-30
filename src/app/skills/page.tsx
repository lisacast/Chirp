"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import PageHeader, { SectionHeader } from "@/components/PageHeader";
import { artEmoji } from "@/components/Art";
import { CheckIcon, PrintIcon } from "@/components/Icons";
import { MODULE_THEME, THEMES } from "@/data/art";
import { MODULES, SKILLS } from "@/data/skills";
import { loadProfile } from "@/lib/profile";

export default function SkillsPage() {
  const [practiced, setPracticed] = useState<string[]>([]);
  const [mod, setMod] = useState("all");
  useEffect(() => setPracticed(loadProfile().practiced), []);

  return (
    <Shell width="wide">
      <PageHeader art="emotion" icon="🃏" title="Skills library" kicker={`${practiced.length} of ${SKILLS.length} skills practiced`}>
        <div className="mt-4 flex flex-wrap gap-2">
          <Link href="/progress" className="chip h-9 bg-p-mint px-4 text-sm text-green-ink">
            🎯 See your bingo card
          </Link>
          <Link href="/skills/print" className="chip h-9 border border-hair bg-white px-4 text-sm">
            <PrintIcon className="h-4 w-4" /> Print cue cards
          </Link>
        </div>
      </PageHeader>

      <div className="no-bar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0" role="group" aria-label="Skill group" data-help="modules">
        {[{ id: "all", name: "All skills", color: "#14121F" }, ...MODULES].map((m) => {
          const on = mod === m.id;
          return (
            <button key={m.id} onClick={() => setMod(m.id)} aria-pressed={on} className={`chip h-10 shrink-0 border px-4 text-sm ${on ? "border-purple bg-p-lilac text-purple" : "border-hair bg-white"}`}>
              {m.id !== "all" && <span className="h-2.5 w-2.5 rounded-full" style={{ background: m.color }} />}
              {m.name}
            </button>
          );
        })}
      </div>

      <div className="mt-6 space-y-8" data-help="skill-grid">
        {MODULES.filter((m) => mod === "all" || m.id === mod).map((m) => {
          const t = THEMES[MODULE_THEME[m.id]];
          const list = SKILLS.filter((s) => s.module === m.id);
          const done = list.filter((s) => practiced.includes(s.id)).length;
          return (
            <section key={m.id}>
              <SectionHeader icon={t.emoji} tint={t.tint} title={m.name} sub={`${m.tagline} · ${done}/${list.length} practiced`} />
              <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {list.map((s) => {
                  const ok = practiced.includes(s.id);
                  return (
                    <li key={s.id}>
                      <Link href={`/skills/${s.id}`} className="flex h-full flex-col gap-3 rounded-[20px] p-4 hover:ring-2 hover:ring-inset" style={{ background: ok ? "#E6F7EE" : t.tint, ["--tw-ring-color" as string]: t.solid }}>
                        <span className="flex items-start justify-between">
                          <span className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-white text-2xl" aria-hidden>
                            {artEmoji(MODULE_THEME[m.id], s.id)}
                          </span>
                          {ok && (
                            <span className="flex h-7 w-7 items-center justify-center rounded-full bg-green text-white" aria-label="practiced">
                              <CheckIcon className="h-4 w-4" />
                            </span>
                          )}
                        </span>
                        <span className="mt-auto">
                          <span className="block font-display text-lg font-extrabold leading-tight">{s.name}</span>
                          <span className="mt-0.5 line-clamp-2 block text-sm text-soft">{s.tagline}</span>
                        </span>
                      </Link>
                    </li>
                  );
                })}
              </ul>
            </section>
          );
        })}
      </div>
    </Shell>
  );
}
