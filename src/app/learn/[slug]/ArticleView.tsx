"use client";

import { TrialText } from "@/components/Offer";
import Link from "next/link";
import { useEffect } from "react";
import Shell from "@/components/Shell";
import ArticleBody from "@/components/ArticleBody";
import { artEmoji } from "@/components/Art";
import { articleTheme, THEMES } from "@/data/art";
import { ARTICLES, getArticle, readMinutes } from "@/data/articles";
import { getSkill, MODULES } from "@/data/skills";
import { markRead } from "@/lib/profile";
import { track } from "@/lib/track";
import JoinNudge from "@/components/JoinNudge";
import DailySignup from "@/components/DailySignup";
import MemberLink, { MembersChip } from "@/components/MemberLink";
import ShareBar from "@/components/ShareBar";

export default function ArticleView({ slug }: { slug: string }) {
  const a = getArticle(slug)!;
  const i = ARTICLES.findIndex((x) => x.slug === slug);
  const next = ARTICLES[(i + 1) % ARTICLES.length];
  const more = ARTICLES.filter((x) => x.section === a.section && x.slug !== slug).slice(0, 3);
  const skills = (a.skills ?? []).map(getSkill).filter(Boolean);

  useEffect(() => {
    const t = setTimeout(() => {
      markRead(slug);
      track("article", slug);
    }, 15000);
    return () => {
      clearTimeout(t);
    };
  }, [slug]);


  return (
    <Shell gated={false} width="medium">
      <article className="mx-auto w-full max-w-[42rem]">
        <nav className="text-sm font-bold">
          <Link href="/learn" className="text-purple hover:underline">
            Articles
          </Link>
          <span className="text-muted"> / {a.section}</span>
        </nav>
        <header className="mt-3 rounded-[28px] p-6 sm:p-8" style={{ background: THEMES[articleTheme(a)].tint }}>
          <div className="flex items-center gap-2">
            <span className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-white text-2xl" aria-hidden>
              {artEmoji(articleTheme(a), a.slug)}
            </span>
            <span className="chip bg-white" style={{ color: THEMES[articleTheme(a)].solid }}>
              {a.section}
            </span>
            <span className="chip bg-white">{readMinutes(a)} min read</span>
          </div>
          <h1 className="mt-4 text-[1.9rem] leading-[1.1] sm:text-[2.5rem]">{a.title}</h1>
          <p className="mt-3 text-lg leading-snug text-soft">{a.dek}</p>
        </header>

        {a.answer && (
          <section className="mt-5 rounded-[22px] border-2 border-hair bg-white p-5" aria-label="The short answer">
            <p className="text-xs font-extrabold uppercase tracking-[0.14em]" style={{ color: THEMES[articleTheme(a)].solid }}>
              The short answer
            </p>
            <p className="mt-1 text-[1.0625rem] font-semibold leading-[1.4] text-ink [text-wrap:pretty]">{a.answer}</p>
          </section>
        )}

        <ShareBar title={a.title} path={`/learn/${a.slug}/`} className="mt-5" />

        <div className="mt-7">
          <ArticleBody body={a.body} />
        </div>

        {a.faq && a.faq.length > 0 && (
          <section className="mt-10">
            <h2 className="text-xl">Common questions</h2>
            <div className="mt-3 grid gap-2">
              {a.faq.map((f) => (
                <details key={f.q} className="card group p-4">
                  <summary className="cursor-pointer list-none font-bold leading-[1.3] [text-wrap:pretty]">
                    {f.q}
                    <span className="float-right ml-2 text-muted group-open:rotate-45" aria-hidden>+</span>
                  </summary>
                  <p className="mt-2 leading-[1.4] text-soft [text-wrap:pretty]">{f.a.includes("14-day free trial") ? <TrialText>{f.a}</TrialText> : f.a}</p>
                </details>
              ))}
            </div>
          </section>
        )}

        {a.sources && a.sources.length > 0 && (
          <section className="mt-8">
            <h2 className="text-base">Sources</h2>
            <ol className="mt-2 list-decimal space-y-1 pl-5 text-sm leading-[1.35] text-soft">
              {a.sources.map((s) => (
                <li key={s.label}>
                  {s.url ? (
                    <a href={s.url} target="_blank" rel="noopener noreferrer" className="underline underline-offset-2 hover:text-ink">
                      {s.label}
                    </a>
                  ) : (
                    s.label
                  )}
                </li>
              ))}
            </ol>
          </section>
        )}

        <ShareBar title={a.title} path={`/learn/${a.slug}/`} className="mt-8" label="Found this useful? Share it with someone." />

        {skills.length > 0 && (
          <section className="mt-10">
            <h2 className="text-xl">Practice these skills</h2>
            <ul className="mt-3 grid gap-3 sm:grid-cols-2">
              {skills.map((s) => {
                const m = MODULES.find((x) => x.id === s!.module)!;
                return (
                  <li key={s!.id}>
                    <MemberLink href={`/skills/${s!.id}`} className="block rounded-[20px] p-4 hover:ring-2 hover:ring-inset" style={{ background: THEMES[articleTheme({ section: "", module: m.id })].tint, ["--tw-ring-color" as string]: m.color }}>
                      <span className="block font-extrabold text-oxford">{s!.name}<MembersChip /></span>
                      <span className="block text-sm text-muted">{s!.tagline}</span>
                    </MemberLink>
                  </li>
                );
              })}
            </ul>
          </section>
        )}

        <JoinNudge />
        <DailySignup source="article" className="mt-6" />

        <p className="mt-10 rounded-2xl border border-[#ffc2d1] bg-p-blush p-4 text-sm text-ink">
          Chirp articles are for learning and practice. They are not medical advice, therapy or a diagnosis. In a crisis, call or text{" "}
          <a href="tel:988" className="font-bold text-coral-ink underline">
            988
          </a>{" "}
          or call 911.
        </p>

        <section className="mt-10">
          <Link href={`/learn/${next.slug}`} className="flex items-center gap-4 rounded-[22px] bg-p-lilac p-5 hover:ring-2 hover:ring-purple">
            <span className="min-w-0 flex-1">
              <span className="text-sm font-extrabold text-purple">Up next</span>
              <span className="block font-display text-xl font-extrabold leading-tight">{next.title}</span>
            </span>
            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white" aria-hidden>→</span>
          </Link>
          {more.length > 0 && (
            <>
              <p className="kicker mt-8">More in {a.section}</p>
              <ul className="card mt-2 divide-y divide-hair overflow-hidden">
                {more.map((m) => (
                  <li key={m.slug}>
                    <Link href={`/learn/${m.slug}`} className="block px-4 py-3 font-bold hover:bg-page">
                      {m.title}
                    </Link>
                  </li>
                ))}
              </ul>
            </>
          )}
        </section>
      </article>
    </Shell>
  );
}
