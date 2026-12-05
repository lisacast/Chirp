"use client";

import { MODULE_THEME, THEMES } from "@/data/art";
import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import PageHeader, { SectionHeader } from "@/components/PageHeader";
import { StreakCard } from "@/components/DashboardCards";
import { badges, lastDays } from "@/lib/rewards";
import { CheckIcon } from "@/components/Icons";
import { ART } from "@/data/art";
import { HeartIcon } from "@/components/Icons";
import { loadProfile, streak, updateProfile, type Profile } from "@/lib/profile";
import { track } from "@/lib/track";
import { bingoState, CARD, FREE, SHORT } from "@/data/bingo";
import { getSkill, MODULES } from "@/data/skills";

export default function ProgressPage() {
  const [p, setP] = useState<Profile | null>(null);
  const [cheer, setCheer] = useState<string | null>(null);

  useEffect(() => {
    const prof = loadProfile();
    const b = bingoState(prof.practiced);
    const seen = prof.bingoLines ?? 0;
    if (b.lines.length > seen) {
      setCheer(b.full ? "Full card! You've practiced every skill on the board. 🎉" : `BINGO! You completed ${b.lines.length === 1 ? "a line" : `${b.lines.length} lines`}. 🎉`);
      for (let i = seen; i < b.lines.length; i++) track("bingo");
      if (b.full) track("bingo_full");
      updateProfile({ bingoLines: b.lines.length });
    }
    setP(loadProfile());
  }, []);

  if (!p) return <Shell width="wide">{null}</Shell>;
  const b = bingoState(p.practiced);
  const winning = new Set(b.lines.flat());
  const days = streak(p);
  const heat = lastDays(p, 63);
  const activeCount = heat.filter((h) => h.active).length;
  const favorites = (p.favorites ?? []).map(getSkill).filter(Boolean);
  const stats = [
    { n: p.practiced.length, label: "Skills practiced", sub: `of 26`, tint: "#F1EAFF", emoji: "🃏" },
    { n: days, label: "Day streak", sub: days ? "Keep it going" : "Start today", tint: "#FFEAF1", emoji: "🔥" },
    { n: p.listened?.length ?? 0, label: "Meditations", sub: "finished", tint: "#E8F1FF", emoji: "🌙" },
    { n: p.read?.length ?? 0, label: "Articles read", sub: "of 50+", tint: "#FFF8DC", emoji: "📚" },
  ];
  const earned = badges(p);

  const aside = (
    <>
      <StreakCard profile={p} />
      <section className="card p-5" aria-labelledby="kit-h">
        <h2 id="kit-h" className="flex items-center gap-2 text-lg">
          <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-p-blush text-lg" aria-hidden>💗</span>
          My coping kit
        </h2>
        {favorites.length === 0 ? (
          <p className="mt-2 text-sm text-soft">
            Tap the <HeartIcon className="inline h-4 w-4" /> on any skill card to save it here, so your go-to skills are one tap away.
          </p>
        ) : (
          <ul className="mt-2 divide-y divide-hair">
            {favorites.map((s) => (
              <li key={s!.id}>
                <Link href={`/skills/${s!.id}`} className="block py-2.5 hover:underline">
                  <span className="block font-bold">{s!.name}</span>
                  <span className="block text-sm text-soft">{s!.tagline}</span>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </section>
    </>
  );

  return (
    <Shell width="wide" aside={aside}>
      <PageHeader art={ART.progress} title="Your progress" kicker="Saved on this device. Share it with your therapist in Settings if you like." />

      {cheer && (
        <div role="status" className="mb-6 rounded-[22px] bg-yellow p-5 text-center font-display text-xl font-extrabold">
          {cheer}
        </div>
      )}

      <section data-help="stats" className="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Your numbers">
        {stats.map((t) => (
          <div key={t.label} className="rounded-[20px] p-4" style={{ background: t.tint }}>
            <p className="flex items-center gap-2 text-sm font-bold">
              <span className="flex h-8 w-8 items-center justify-center rounded-[10px] bg-white" aria-hidden>{t.emoji}</span>
              {t.label}
            </p>
            <p className="mt-3 font-display text-4xl font-extrabold leading-none">{t.n}</p>
            <p className="mt-1 text-xs font-semibold text-soft">{t.sub}</p>
          </div>
        ))}
      </section>

      <section className="card mt-5 p-5" aria-labelledby="act-h">
        <div className="flex flex-wrap items-baseline justify-between gap-2">
          <h2 id="act-h" className="text-lg">Practice activity</h2>
          <p className="text-sm text-soft">Last 9 weeks</p>
        </div>
        <p className="font-display text-3xl font-extrabold">
          {activeCount} <span className="text-base font-bold text-soft">active days</span>
        </p>
        <div className="mt-3 grid max-w-[340px] grid-flow-col grid-rows-7 gap-1.5" style={{ gridTemplateColumns: "repeat(9, minmax(0, 1fr))" }} role="img" aria-label={`${activeCount} active days in the last 9 weeks`}>
          {heat.map((h) => (
            <span key={h.k} title={h.k} className={`aspect-square rounded-[5px] ${h.active ? "bg-purple" : "bg-p-lilac"} ${h.today ? "ring-2 ring-ink ring-offset-1" : ""}`} />
          ))}
        </div>
      </section>

      <section className="mt-7" aria-labelledby="badge-h">
        <SectionHeader id="badge-h" icon="🏅" tint="#FFF8DC" title="Badges" sub="Small rewards for showing up" />
        <ul className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          {earned.map((x) => {
            const got = x.have >= x.need;
            return (
              <li key={x.id} className={`flex flex-col rounded-[20px] border p-4 ${got ? "border-transparent bg-p-mint" : "border-hair bg-white"}`}>
                <span className="flex items-start justify-between">
                  <span className={`flex h-14 w-14 items-center justify-center rounded-full text-3xl ${got ? "bg-white" : ""}`} style={got ? undefined : { background: x.tint, filter: x.have ? "none" : "grayscale(1)", opacity: x.have ? 1 : 0.6 }} aria-hidden>
                    {x.emoji}
                  </span>
                  {got && (
                    <span className="flex h-7 w-7 items-center justify-center rounded-full bg-green text-white" aria-label="earned">
                      <CheckIcon className="h-4 w-4" />
                    </span>
                  )}
                </span>
                <span className="mt-3 font-extrabold leading-tight">{x.name}</span>
                <span className="text-xs text-soft">{x.desc}</span>
                <span className="mt-3 flex items-center gap-2">
                  <span className="bar flex-1"><span style={{ width: `${(x.have / x.need) * 100}%` }} /></span>
                  <span className="text-xs font-bold text-soft">{x.have}/{x.need}</span>
                </span>
              </li>
            );
          })}
        </ul>
      </section>

      <section className="mt-7" aria-labelledby="bingo-h" data-help="bingo">
        <SectionHeader id="bingo-h" icon="🎯" tint="#E6F7EE" title="Skills bingo" sub={`${b.count} of 25 squares · ${b.lines.length} bingo${b.lines.length === 1 ? "" : "s"}`} />
        <div className="mx-auto max-w-xl rounded-[26px] bg-p-yellow p-2 sm:p-3">
          <div className="grid grid-cols-5 gap-1.5 sm:gap-2">
            {["C", "H", "I", "R", "P"].map((l) => (
              <div key={l} className="py-1 text-center font-display text-2xl font-extrabold sm:text-3xl">
                {l}
              </div>
            ))}
            {CARD.map((id, i) => {
              const done = b.done[i];
              if (id === FREE)
                return (
                  <div key={id} className="flex aspect-square flex-col items-center justify-center rounded-xl bg-yellow p-1 text-center">
                    <span className="text-xl sm:text-3xl" aria-hidden>🐦</span>
                    <span className="text-[0.6rem] font-extrabold sm:text-xs">Free</span>
                  </div>
                );
              const s = getSkill(id)!;
              const color = MODULES.find((m) => m.id === s.module)!.color;
              const tk = MODULE_THEME[s.module];
              return (
                <Link
                  key={id}
                  href={`/skills/${id}`}
                  aria-label={`${s.name}${done ? ", practiced" : ""}`}
                  className={`relative flex aspect-square items-center justify-center overflow-hidden rounded-xl p-1 text-center text-[0.6rem] font-bold leading-tight sm:text-xs ${winning.has(i) ? "ring-[3px] ring-purple" : ""}`}
                  style={done ? { background: THEMES[tk].tint, boxShadow: `inset 0 0 0 2px ${color}` } : { background: "#fff" }}
                >
                  <span className="line-clamp-3 break-words">{SHORT[id] ?? s.name}</span>
                  {done && (
                    <span aria-hidden className="absolute right-0.5 top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-green text-white sm:h-5 sm:w-5">
                      <CheckIcon className="h-3 w-3" />
                    </span>
                  )}
                </Link>
              );
            })}
          </div>
        </div>
        <p className="mx-auto mt-3 max-w-xl text-sm text-soft">Tap a square to open that skill, then tap &ldquo;I practiced this&rdquo; on the back of the card. Five in a row is a bingo.</p>
      </section>
    </Shell>
  );
}
