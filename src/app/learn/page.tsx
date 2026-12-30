import Link from "next/link";
import Shell from "@/components/Shell";
import { artEmoji } from "@/components/Art";
import Mascot from "@/components/Mascot";
import JoinNudge from "@/components/JoinNudge";
import DailySignup from "@/components/DailySignup";
import PageHeader, { SectionHeader } from "@/components/PageHeader";
import { ART, articleTheme, sectionTheme, THEMES } from "@/data/art";
import { ARTICLES, getArticle, readMinutes, SECTIONS } from "@/data/articles";
import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/learn",
  "Articles: calm down, stop overthinking, and learn DBT skills",
  "Free, plain-language articles for real life: how to calm down fast, stop overthinking, handle being left on read, sleep with racing thoughts, plus guides to every DBT skill.",
);

const th = (a: (typeof ARTICLES)[number]) => articleTheme(a);

export default function LearnPage() {
  const lead = getArticle("how-to-calm-down-fast") ?? ARTICLES[0];
  const picks = ["stop-overthinking", "left-on-read", "2am-anxiety"].map((s) => getArticle(s) ?? ARTICLES[1]);
  return (
    <Shell gated={false} width="wide">
      <PageHeader art={ART.learn} kicker={`${ARTICLES.length} free articles for hard moments, everyday feelings and DBT skills. Read and share any of them.`} title="Articles" />

      <div className="grid gap-4 lg:grid-cols-[1.5fr_1fr]">
        <Link href={`/learn/${lead.slug}`} className="flex flex-col justify-between gap-6 rounded-[28px] bg-p-yellow p-6 hover:ring-2 hover:ring-yellow sm:flex-row sm:items-center sm:p-8">
          <span className="min-w-0">
            <span className="chip bg-white text-ink">⭐ Start here · {readMinutes(lead)} min</span>
            <span className="mt-3 block font-display text-[1.9rem] font-extrabold leading-[1.1] sm:text-[2.4rem]">{lead.title}</span>
            <span className="btn btn-primary mt-5 !w-auto self-start sm:inline-flex">Read it</span>
          </span>
          <Mascot size={140} costume="grad" className="self-center" />
        </Link>
        <ul className="grid gap-3">
          {picks.map((a) => (
            <li key={a.slug}>
              <Link href={`/learn/${a.slug}`} className="card flex h-full items-center gap-3 p-3 hover:border-[#d9d6ce]">
                <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-[16px] text-3xl" style={{ background: THEMES[th(a)].tint }} aria-hidden>
                  {artEmoji(th(a), a.slug)}
                </span>
                <span className="min-w-0">
                  <span className="text-xs font-extrabold" style={{ color: THEMES[th(a)].solid }}>{a.section}</span>
                  <span className="block font-bold leading-snug">{a.title}</span>
                </span>
              </Link>
            </li>
          ))}
        </ul>
      </div>

      <DailySignup source="articles" className="mt-8" />

      {SECTIONS.map((s) => {
        const t = sectionTheme(s.name);
        return (
          <section key={s.name} className="mt-9">
            <SectionHeader icon={t.emoji} tint={t.tint} title={s.name} sub={s.blurb} />
            <ul className="grid grid-cols-2 gap-3 lg:grid-cols-4">
              {ARTICLES.filter((a) => a.section === s.name).map((a) => {
                return (
                  <li key={a.slug}>
                    <Link href={`/learn/${a.slug}`} className="flex h-full flex-col gap-3 rounded-[20px] p-4 hover:ring-2 hover:ring-inset" style={{ background: THEMES[th(a)].tint, ["--tw-ring-color" as string]: THEMES[th(a)].solid }}>
                      <span className="flex items-start justify-between">
                        <span className="flex h-11 w-11 items-center justify-center rounded-[14px] bg-white text-2xl" aria-hidden>
                          {artEmoji(th(a), a.slug)}
                        </span>
                        <span className="chip bg-white">{readMinutes(a)} min</span>
                      </span>
                      <span className="mt-auto font-bold leading-snug">{a.title}</span>
                    </Link>
                  </li>
                );
              })}
            </ul>
          </section>
        );
      })}

      <section className="mt-10 grid gap-3 sm:grid-cols-2">
        <a href="/newsroom/#articles" className="card flex flex-col gap-1 p-5 hover:border-[#d9d6ce]">
          <span className="kicker">Newsroom</span>
          <span className="font-display text-xl font-extrabold leading-[1.2]">Stories about Chirp and DBT research</span>
          <span className="text-sm leading-[1.35] text-soft">Feature stories and news releases, free to share or republish with a link back to Chirp.</span>
        </a>
        <a href="/practice/" className="card flex flex-col gap-1 p-5 hover:border-[#d9d6ce]">
          <span className="kicker">Tips and practices</span>
          <span className="font-display text-xl font-extrabold leading-[1.2]">Quick tips and a breathing pacer</span>
          <span className="text-sm leading-[1.35] text-soft">Small habits for hard days and a guided breath you can use right now, no account needed.</span>
        </a>
      </section>
      <JoinNudge title="Ready to practice these skills in real life?" text="Tell Chirp what's going on and it walks you through a skill that fits, one step at a time. Free for 14 days." />
    </Shell>
  );
}
