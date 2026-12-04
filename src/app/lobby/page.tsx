"use client";

import AddToHomeScreen from "@/components/AddToHomeScreen";
import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import { TalkWelcome } from "@/components/TalkSwitch";
import Mascot from "@/components/Mascot";
import ToolCard from "@/components/ToolCard";
import { SectionHeader, SeeAll } from "@/components/PageHeader";
import { ArrowRightIcon, CheckIcon, SendIcon } from "@/components/Icons";
import { DailyGoalCard, StreakCard } from "@/components/DashboardCards";
import { MODULE_THEME, moduleTheme, articleTheme, THEMES } from "@/data/art";
import { artEmoji } from "@/components/Art";
import { REFLECTIONS } from "@/data/reflections";
import { getTool, TOOLS } from "@/data/tools";
import type { ModuleId } from "@/data/skills";
import { doneToday, loadProfile, todaysMood, type Profile } from "@/lib/profile";
import { isOn } from "@/lib/features";
import { MOOD_EMOJI } from "@/lib/rewards";
import { ARTICLES, readMinutes } from "@/data/articles";
import { MEDITATIONS } from "@/data/meditations";
import { getSkill, MODULES } from "@/data/skills";

// Skill suggestion for today's mood.
const FOR_MOOD: Record<string, string> = {
  happy: "positive-events",
  calm: "wise-mind",
  loved: "give",
  meh: "participate",
  tired: "please",
  worried: "observe",
  sad: "self-soothe",
  angry: "opposite-action-er",
  stressed: "improve",
  embarrassed: "non-judgmental",
  numb: "self-soothe",
  overwhelmed: "accepts",
};

const ROWS: { module: ModuleId; title: string }[] = [
  { module: "distress-tolerance", title: "Calm down fast" },
  { module: "emotion-regulation", title: "Work with feelings" },
  { module: "mindfulness", title: "Steady your mind" },
  { module: "interpersonal", title: "With other people" },
];
const BREATHS = ["calm-breath", "box-breath", "ocean-breath", "double-sigh", "relax-478", "wise-mind-breath", "triangle-breath"];
const rotate = <T,>(a: T[], n: number) => (a.length ? [...a.slice(n % a.length), ...a.slice(0, n % a.length)] : a);

const CHIPS = ["I'm stressed and can't switch off", "Help me calm down right now", "I had a fight with a friend", "I did something I regret"];

const dayIndex = () => Math.floor(Date.now() / 86400000);

export default function Today() {
  const [profile, setProfile] = useState<Profile | null>(null);
  useEffect(() => setProfile(loadProfile()), []);

  const mood = profile ? todaysMood(profile) : undefined;
  const name = profile?.nickname;
  const d = dayIndex();
  const reflection = REFLECTIONS[d % REFLECTIONS.length];
  const reflTool = getTool(reflection.tool);
  const unread = ARTICLES.filter((a) => !profile?.read?.includes(a.slug));
  const reads = rotate(unread.length >= 3 ? unread : ARTICLES, d * 3).slice(0, 3);
  const meds = rotate(MEDITATIONS, d).slice(0, 3);
  const skill = getSkill(mood ? FOR_MOOD[mood] ?? "wise-mind" : ["wise-mind", "self-soothe", "dear-man", "radical-acceptance", "please", "observe", "opposite-action-er"][d % 7])!;
  const breathTool = getTool(BREATHS[d % BREATHS.length])!;
  const mod = MODULES.find((m) => m.id === skill.module)!;
  const skillTheme = THEMES[MODULE_THEME[skill.module] ?? "learn"];
  const date = new Date().toLocaleDateString(undefined, { weekday: "long", month: "long", day: "numeric" });
  const on = (f: string) => isOn(profile, f);

  const plan = [
    { kind: "mood", done: doneToday(profile, "mood"), title: "Check in with how you feel", sub: mood ? `Feeling ${mood} ${MOOD_EMOJI[mood] ?? ""}` : "Takes 10 seconds", href: "/mood" },
    { kind: "tool", done: doneToday(profile, "tool"), title: `Try a tool: ${breathTool.name}`, sub: `${breathTool.minutes} min`, href: `/tools/${breathTool.id}` },
    { kind: "skill", done: doneToday(profile, "skill"), title: `Practice today's skill: ${skill.name}`, sub: mod.name, href: `/skills/${skill.id}` },
    on("learn") || on("meditate")
      ? {
          kind: "learn",
          done: doneToday(profile, "read") || doneToday(profile, "meditate"),
          title: on("meditate") ? `Read or meditate: ${meds[0].title}` : `Read: ${reads[0].title}`,
          sub: on("meditate") ? `${meds[0].minutes} min` : `${readMinutes(reads[0])} min read`,
          href: on("meditate") ? `/meditate?play=${meds[0].id}` : `/learn/${reads[0].slug}`,
        }
      : { kind: "learn", done: doneToday(profile, "chat"), title: "Talk something through with Chirp", sub: "Private, nothing saved", href: "/chat" },
  ];
  const current = plan.findIndex((p) => !p.done);

  const shortcuts = [
    { href: `/tools/${breathTool.id}`, tint: "#FFEAF1", art: "🌊", title: "Calm down now", text: "A one-minute breathing tool to slow things down.", cta: "Start breathing" },
    { href: "/tools/chain-analysis", tint: "#F1EAFF", art: "🔗", title: "Chain analysis", text: "Trace what happened, link by link, and find where a skill could help.", cta: "Start worksheet" },
    ...(on("roleplay")
      ? [{ href: "/chat?mode=practice", tint: "#E8F1FF", art: "mascot", title: "Practice a talk", text: "Role-play a hard conversation with Chirp before the real one.", cta: "Pick a scenario" }]
      : [{ href: "/skills", tint: "#E8F1FF", art: "🃏", title: "Skill cards", text: "Flip through core skills from all four DBT modules, one card at a time.", cta: "Open cards" }]),
  ];

  const aside = (
    <>
      <DailyGoalCard profile={profile} />
      {on("progress") && <StreakCard profile={profile} />}
      {on("reflection") && (
        <section className="rounded-[20px] bg-p-yellow p-5" aria-labelledby="refl-h">
          <h2 id="refl-h" className="text-sm font-extrabold text-soft">
            💭 Something to sit with
          </h2>
          <p className="mt-2 font-semibold leading-snug">{reflection.text}</p>
          {reflTool && (
            <Link href={`/tools/${reflTool.id}`} className="btn btn-secondary mt-4 !min-h-10 text-sm">
              Try it: {reflTool.name}
            </Link>
          )}
        </section>
      )}
    </>
  );

  return (
    <Shell width="wide" aside={aside}>
      {/* Greeting + ask */}
      <section className="relative overflow-hidden rounded-[28px] bg-p-lilac p-5 sm:p-7">
        <div className="flex items-start gap-4">
          <div className="min-w-0 flex-1">
            <p className="text-sm font-bold text-soft">{date}</p>
            <h1 className="mt-1 font-display text-[1.9rem] font-extrabold leading-[1.1] sm:text-[2.4rem]">
              Hi{name ? ` ${name}` : " there"}, how can I help today?
            </h1>
            <Link href="/mood" className="chip mt-3 h-9 bg-white px-4 text-sm text-ink">
              {mood ? `${MOOD_EMOJI[mood] ?? ""} Feeling ${mood} · change` : "😊 How are you feeling?"}
            </Link>
          </div>
          <span className="hidden sm:block"><Mascot size={112} /></span>
          <span className="sm:hidden"><Mascot size={56} /></span>
        </div>
        <Link href="/chat" data-help="ask" className="mt-5 flex min-h-14 items-center gap-3 rounded-2xl border border-hair bg-white py-2 pl-4 pr-2">
          <span className="flex-1 text-soft">Ask Chirp anything…</span>
          <span className="flex h-10 w-10 items-center justify-center rounded-full bg-yellow">
            <SendIcon className="h-5 w-5" />
          </span>
        </Link>
        <div className="no-bar -mx-5 mt-3 flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:flex-wrap sm:px-0">
          {CHIPS.map((c) => (
            <Link key={c} href={`/chat?q=${encodeURIComponent(c)}`} className="chip h-9 shrink-0 border border-[#ddd0fb] bg-white/70 px-3.5 text-sm text-ink hover:bg-white">
              {c}
            </Link>
          ))}
        </div>
      </section>

      <AddToHomeScreen dismissible className="mt-4" />
      <TalkWelcome />

      {/* Shortcut cards */}
      <section className="mt-5 grid gap-3 sm:grid-cols-3" data-help="shortcuts" aria-label="Quick starts">
        {shortcuts.map((s) => (
          <Link key={s.title} href={s.href} className="group grid grid-cols-[auto_1fr_auto] items-center gap-x-3 rounded-[22px] p-4 hover:ring-2 hover:ring-ink/10 sm:flex sm:flex-col sm:items-stretch" style={{ background: s.tint }}>
            <span className="flex items-start justify-between">
              <span className="flex h-14 items-center text-[2.6rem] leading-none sm:h-16 sm:text-5xl" aria-hidden>
                {s.art === "mascot" ? <Mascot size={56} costume="cap" /> : s.art}
              </span>
              <span className="hidden h-9 w-9 items-center justify-center rounded-full bg-white sm:flex">
                <ArrowRightIcon className="h-5 w-5" />
              </span>
            </span>
            <span className="min-w-0 sm:mt-3">
              <span className="block font-display text-xl font-extrabold leading-tight">{s.title}</span>
              <span className="mt-0.5 block text-sm text-soft">{s.text}</span>
            </span>
            <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white sm:hidden">
              <ArrowRightIcon className="h-5 w-5" />
            </span>
          </Link>
        ))}
      </section>

      {/* Today's plan */}
      <section className="mt-6" data-help="plan" aria-labelledby="plan-h">
        <SectionHeader id="plan-h" icon="📝" tint="#FFF8DC" title="Today's plan" sub={current === -1 ? "All four done. See you tomorrow!" : `Step ${current + 1} of 4`} />
        <ol className="card divide-y divide-hair overflow-hidden">
          {plan.map((p, i) => {
            const isCur = i === current;
            return (
              <li key={p.kind}>
                <Link href={p.href} className={`flex items-center gap-3 px-4 py-3 ${isCur ? "bg-p-yellow" : "hover:bg-page"}`}>
                  <span
                    className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-extrabold ${
                      p.done ? "bg-green text-white" : isCur ? "border-2 border-yellow bg-white" : "border border-hair bg-white text-soft"
                    }`}
                  >
                    {p.done ? <CheckIcon className="h-5 w-5" /> : i + 1}
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className={`block font-bold leading-snug ${p.done ? "text-soft line-through" : ""}`}>{p.title}</span>
                    <span className="block text-sm text-soft">{p.done ? "Done" : p.sub}</span>
                  </span>
                  {!p.done && <ArrowRightIcon className="h-5 w-5 shrink-0 text-soft" />}
                </Link>
              </li>
            );
          })}
        </ol>
      </section>

      {/* Today's skill */}
      <section className="mt-6 flex flex-col gap-4 rounded-[28px] p-5 sm:flex-row sm:items-center sm:p-6" style={{ background: skillTheme.tint }}>
        <span className="flex h-20 w-20 shrink-0 items-center justify-center rounded-[22px] bg-white text-5xl" aria-hidden>
          {artEmoji(MODULE_THEME[skill.module], skill.id)}
        </span>
        <div className="min-w-0 flex-1">
          <p className="chip bg-white" style={{ color: skillTheme.solid }}>
            {mood ? `For feeling ${mood}` : "Today's skill"} · {mod.name}
          </p>
          <h2 className="mt-2 font-display text-2xl font-extrabold leading-tight">{skill.name}</h2>
          <p className="mt-0.5 text-soft">{skill.tagline}</p>
        </div>
        <div className="flex shrink-0 gap-2 sm:flex-col">
          <Link href={`/skills/${skill.id}`} className="btn btn-primary !w-auto flex-1 text-sm">
            Open the card
          </Link>
          {on("learn") && (
            <Link href={`/learn/skill-${skill.id}`} className="btn btn-secondary !w-auto flex-1 text-sm">
              Read the guide
            </Link>
          )}
        </div>
      </section>

      {/* Tools */}
      <section className="mt-7" data-help="tools" aria-labelledby="tools-h">
        <SectionHeader id="tools-h" icon="🧰" tint="#E8F1FF" title="Tools" sub="Short, hands-on exercises" action={<SeeAll href="/tools">All {TOOLS.length}</SeeAll>} />
        <div className="space-y-5">
          {ROWS.map((r) => (
            <div key={r.module}>
              <p className="text-sm font-extrabold" style={{ color: moduleTheme(r.module).solid }}>
                {r.title}
              </p>
              <div className="no-bar -mx-4 mt-2 flex snap-x gap-3 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0">
                {rotate(
                  TOOLS.filter((x) => x.module === r.module && x.id !== "chain-analysis"),
                  d,
                )
                  .slice(0, 8)
                  .map((x) => (
                    <ToolCard key={x.id} tool={x} wide />
                  ))}
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* Read + Meditate lists */}
      {(on("learn") || on("meditate")) && (
        <div className={`mt-7 grid gap-6 ${on("learn") && on("meditate") ? "lg:grid-cols-2" : ""}`}>
          {on("learn") && (
            <section aria-labelledby="read-h">
              <SectionHeader id="read-h" icon="📚" tint="#FFF8DC" title="Keep reading" action={<SeeAll href="/learn">All articles</SeeAll>} />
              <ul className="card divide-y divide-hair overflow-hidden">
                {reads.map((a) => {
                  const th = articleTheme(a);
                  return (
                    <li key={a.slug}>
                      <Link href={`/learn/${a.slug}`} className="flex items-center gap-3 p-3 hover:bg-page">
                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] text-2xl" style={{ background: THEMES[th].tint }} aria-hidden>
                          {artEmoji(th, a.slug)}
                        </span>
                        <span className="min-w-0 flex-1">
                          <span className="line-clamp-2 block font-bold leading-snug">{a.title}</span>
                          <span className="block text-xs font-bold" style={{ color: THEMES[th].solid }}>
                            {a.section} · {readMinutes(a)} min
                          </span>
                        </span>
                      </Link>
                    </li>
                  );
                })}
              </ul>
            </section>
          )}
          {on("meditate") && (
            <section aria-labelledby="med-h">
              <SectionHeader id="med-h" icon="🌙" tint="#F1EAFF" title="Meditate" action={<SeeAll href="/meditate">All meditations</SeeAll>} />
              <ul className="card divide-y divide-hair overflow-hidden">
                {meds.map((m) => (
                  <li key={m.id}>
                    <Link href={`/meditate?play=${m.id}`} className="flex items-center gap-3 p-3 hover:bg-page">
                      <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-p-lilac text-2xl" aria-hidden>
                        {artEmoji("meditate", m.id)}
                      </span>
                      <span className="min-w-0 flex-1">
                        <span className="block font-bold leading-snug">{m.title}</span>
                        <span className="block text-xs font-bold text-[#5B3FD9]">{m.minutes} min</span>
                      </span>
                      <span className="chip bg-yellow text-ink">Start</span>
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          )}
        </div>
      )}
    </Shell>
  );
}
