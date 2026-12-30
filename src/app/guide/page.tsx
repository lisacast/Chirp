import Link from "next/link";
import Shell from "@/components/Shell";
import DailySignup from "@/components/DailySignup";
import PageHeader from "@/components/PageHeader";
import GuideSearch from "@/components/GuideSearch";
import { GUIDE, GUIDE_GROUPS } from "@/data/guide";
import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/guide",
  "Chirp help guide: how to use every feature",
  "Step-by-step help for Chirp, the DBT skills app for ages 13+, with screenshots and short animations: talking with Chirp, tools, skill cards, chain analysis, getting help fast, privacy and membership.",
);

export default function GuidePage() {
  const items = GUIDE.map((a) => ({
    slug: a.slug,
    icon: a.icon,
    title: a.title,
    summary: a.summary,
    words: `${a.title} ${a.summary} ${a.keywords ?? ""}`.toLowerCase(),
  }));
  return (
    <Shell gated={false} width="wide">
      <PageHeader art="learn" icon="📘" title="Help guide" kicker="How to use Chirp, step by step, with pictures" />
      <div className="max-w-2xl">
        <GuideSearch items={items} />
      </div>

      <div className="mb-8 grid gap-3 sm:grid-cols-2">
        <div className="rounded-[20px] bg-p-mint p-4">
          <p className="font-extrabold">Chirp is</p>
          <p className="mt-1 text-sm">A friendly AI guide for practicing skills for big feelings, stress and relationships, any time of day. Every chat starts fresh.</p>
        </div>
        <div className="rounded-[20px] bg-p-blush p-4">
          <p className="font-extrabold">Chirp isn&apos;t</p>
          <p className="mt-1 text-sm">A therapist, a medical app or an emergency service. In crisis, <Link href="/help/" className="font-bold underline">get help now</Link>: call or text 988, or call 911.</p>
        </div>
      </div>

      <div className="grid gap-5 lg:grid-cols-2">
        {GUIDE_GROUPS.map((g) => {
          const list = GUIDE.filter((a) => a.group === g.id);
          return (
            <section key={g.id} id={g.id} aria-labelledby={`g-${g.id}`} className="card scroll-mt-20 p-4 sm:p-5">
              <div className="mb-2 flex items-center gap-3">
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] text-xl" style={{ background: g.tint }} aria-hidden>
                  {g.icon}
                </span>
                <div>
                  <h2 id={`g-${g.id}`} className="font-display text-xl font-extrabold leading-tight">
                    {g.title}
                  </h2>
                  <p className="text-sm text-soft">{g.blurb}</p>
                </div>
              </div>
              <ul className="divide-y divide-hair">
                {list.map((a) => (
                  <li key={a.slug}>
                    <Link href={`/guide/${a.slug}/`} className="flex items-center gap-3 py-2.5 hover:text-purple">
                      <span className="w-7 text-center text-lg" aria-hidden>
                        {a.icon}
                      </span>
                      <span className="flex-1 font-bold leading-snug">{a.title}</span>
                      <span aria-hidden className="text-soft">
                        →
                      </span>
                    </Link>
                  </li>
                ))}
              </ul>
            </section>
          );
        })}
      </div>

      <div className="mt-8 grid gap-3 sm:grid-cols-2">
        <div className="card p-5">
          <p className="font-extrabold">Still have a question?</p>
          <p className="mt-1 text-sm">See the <Link href="/faq/" className="font-bold text-purple underline">FAQ</Link>, or write to Chirp Support at support@playchirp.com. We&apos;re glad to help with anything.</p>
        </div>
        <div className="card p-5">
          <p className="font-extrabold">Prefer paper?</p>
          <p className="mt-1 text-sm">Download the whole guide as a PDF to read offline or print.</p>
          <a href="/guide/chirp-help-guide.pdf" download className="btn btn-secondary mt-3 !min-h-10 text-sm sm:!w-auto">
            Download the PDF
          </a>
        </div>
      </div>
      <DailySignup source="guide" className="mt-10" />
    </Shell>
  );
}
