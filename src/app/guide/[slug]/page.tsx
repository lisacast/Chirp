import Link from "next/link";
import { notFound } from "next/navigation";
import Shell from "@/components/Shell";
import { TrialText } from "@/components/Offer";
import PageHeader from "@/components/PageHeader";
import GuideMedia from "@/components/GuideMedia";
import { GUIDE, GUIDE_GROUPS, guideBySlug } from "@/data/guide";
import { ldJson, pageMeta, SITE_URL } from "@/lib/seo";

export function generateStaticParams() {
  return GUIDE.map((a) => ({ slug: a.slug }));
}

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const a = guideBySlug(slug);
  if (!a) return {};
  return pageMeta(`/guide/${a.slug}`, `${a.title} | Chirp help guide`, `${a.summary} ${a.intro}`.slice(0, 160));
}

/** Article + breadcrumb data so search and AI tools see each help article as part of the guide. */
function guideGraph(a: NonNullable<ReturnType<typeof guideBySlug>>, groupTitle: string) {
  const url = `${SITE_URL}/guide/${a.slug}/`;
  return {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "TechArticle",
        "@id": `${url}#article`,
        headline: a.title,
        description: a.summary,
        url,
        mainEntityOfPage: url,
        articleSection: `Help guide: ${groupTitle}`,
        inLanguage: "en-US",
        isAccessibleForFree: true,
        dateModified: a.checked,
        author: { "@id": `${SITE_URL}/#org` },
        publisher: { "@id": `${SITE_URL}/#org` },
        isPartOf: { "@id": `${SITE_URL}/#website` },
        about: { "@id": `${SITE_URL}/#app` },
      },
      {
        "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Chirp", item: `${SITE_URL}/` },
          { "@type": "ListItem", position: 2, name: "Help guide", item: `${SITE_URL}/guide/` },
          { "@type": "ListItem", position: 3, name: a.title, item: url },
        ],
      },
    ],
  };
}

export default async function GuideArticlePage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const a = guideBySlug(slug);
  if (!a) notFound();
  const group = GUIDE_GROUPS.find((g) => g.id === a.group)!;
  const related = (a.related ?? []).map(guideBySlug).filter(Boolean) as typeof GUIDE;
  const hasMedia = a.media.length > 0;
  const internal = (href: string) => href.startsWith("/") && !/^\/(pro|plus|clinicians|programs|contact)\b/.test(href);

  return (
    <Shell gated={false} width="wide">
      <script type="application/ld+json" dangerouslySetInnerHTML={ldJson(guideGraph(a, group.title))} />
      <nav aria-label="Breadcrumb" className="mb-2 text-sm font-bold text-soft">
        <Link href="/guide/" className="text-purple underline">
          Help guide
        </Link>{" "}
        / {group.title}
      </nav>
      <PageHeader art="learn" icon={a.icon} title={a.title} kicker={<TrialText>{a.summary}</TrialText>} />

      <div className={hasMedia ? "grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,360px)]" : "max-w-2xl"}>
        <article className="min-w-0 max-w-2xl">
          <p className="text-[1.0625rem] leading-[1.45]"><TrialText>{a.intro}</TrialText></p>

          {a.steps && (
            <ol className="mt-4 space-y-2">
              {a.steps.map((s, i) => (
                <li key={i} className="flex gap-3 rounded-[16px] bg-white p-3 leading-[1.35] ring-1 ring-hair">
                  <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-p-yellow text-sm font-extrabold" aria-hidden>
                    {i + 1}
                  </span>
                  <span className="pt-0.5">{s}</span>
                </li>
              ))}
            </ol>
          )}

          {a.more?.map((m, i) => (
            <p key={i} className="mt-4 leading-[1.45]">
              {m.lead && <b>{m.lead} </b>}
              {m.text}
            </p>
          ))}

          {a.tips && (
            <div className="mt-5 rounded-[18px] p-4" style={{ background: "#FFF8DC" }}>
              <p className="font-extrabold">💡 Tips</p>
              <ul className="mt-1.5 list-disc space-y-1 pl-5 leading-[1.35]">
                {a.tips.map((t, i) => (
                  <li key={i}>{t}</li>
                ))}
              </ul>
            </div>
          )}

          {a.links && (
            <div className="mt-5 flex flex-wrap gap-2">
              {a.links.map((l) =>
                internal(l.href) ? (
                  <Link key={l.href} href={l.href} className="btn btn-secondary !min-h-10 text-sm sm:!w-auto">
                    {l.label} →
                  </Link>
                ) : (
                  <a key={l.href} href={l.href} className="btn btn-secondary !min-h-10 text-sm sm:!w-auto">
                    {l.label} →
                  </a>
                ),
              )}
            </div>
          )}
        </article>

        {hasMedia && (
          <div className="flex flex-col gap-5 lg:sticky lg:top-20">
            {a.media.map((m, i) => (
              <GuideMedia key={m.src} m={m} eager={i === 0} />
            ))}
          </div>
        )}
      </div>

      {related.length > 0 && (
        <section aria-labelledby="rel-h" className="mt-10 max-w-2xl">
          <h2 id="rel-h" className="font-display text-xl font-extrabold">
            Related help
          </h2>
          <ul className="mt-2 divide-y divide-hair rounded-[18px] border border-hair bg-white px-4">
            {related.map((r) => (
              <li key={r.slug}>
                <Link href={`/guide/${r.slug}/`} className="flex items-center gap-3 py-2.5 hover:text-purple">
                  <span className="w-7 text-center text-lg" aria-hidden>
                    {r.icon}
                  </span>
                  <span className="flex-1">
                    <span className="block font-bold">{r.title}</span>
                    <span className="block text-sm text-soft"><TrialText>{r.summary}</TrialText></span>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        </section>
      )}

      <p className="mt-8 max-w-2xl text-sm text-soft">
        Still stuck? Write to Chirp Support at support@playchirp.com. In crisis, call or text 988, or call 911.
      </p>
    </Shell>
  );
}
