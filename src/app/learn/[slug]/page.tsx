import { notFound } from "next/navigation";
import { ARTICLES, getArticle, type Article } from "@/data/articles";
import { ldJson, pageMeta, SITE_URL } from "@/lib/seo";
import ArticleView from "./ArticleView";

export function generateStaticParams() {
  return ARTICLES.map((a) => ({ slug: a.slug }));
}

// Search snippets read best at 120-160 characters; most deks are shorter, so add a plain line about the guide.
const seoDesc = (a: Article) => {
  const long = " A free, plain-language guide from Chirp, the DBT skills app.";
  const short = " A free guide from Chirp.";
  return a.dek.length + long.length <= 160 ? a.dek + long : a.dek.length + short.length <= 160 ? a.dek + short : a.dek;
};

const seoTitle = (a: Article) => (a.section === "Skill Guides" ? a.title.replace(": a complete guide", " (DBT skill): how to use it") : a.title);

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }) {
  const a = getArticle((await params).slug);
  if (!a) return {};
  const m = pageMeta(`/learn/${a.slug}`, seoTitle(a), seoDesc(a));
  // Each article has its own share image (scripts/og/render-articles.js).
  const img = { url: `/og/learn/${a.slug}.jpg`, width: 1200, height: 630, alt: a.title };
  return { ...m, openGraph: { ...m.openGraph, type: "article", images: [img] }, twitter: { ...m.twitter, images: [{ url: img.url, alt: img.alt }] } };
}

function articleGraph(a: Article) {
  const url = `${SITE_URL}/learn/${a.slug}/`;
  const text = a.body.map((b) => b.replace(/^(## |- |> |\d+\. )/, "")).join(" ");
  return {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Article",
        "@id": `${url}#article`,
        headline: seoTitle(a),
        description: a.dek,
        url,
        mainEntityOfPage: url,
        image: `${SITE_URL}/og/learn/${a.slug}.jpg`,
        articleSection: a.section,
        wordCount: text.split(/\s+/).length,
        inLanguage: "en-US",
        isAccessibleForFree: true,
        datePublished: "2026-11-27",
        dateModified: "2026-12-01",
        author: { "@id": `${SITE_URL}/#org` },
        publisher: { "@id": `${SITE_URL}/#org` },
        isPartOf: { "@id": `${SITE_URL}/#website` },
        about: { "@type": "Thing", name: "Dialectical behavior therapy skills" },
      },
      {
        "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Chirp", item: `${SITE_URL}/` },
          { "@type": "ListItem", position: 2, name: "Articles", item: `${SITE_URL}/learn/` },
          { "@type": "ListItem", position: 3, name: seoTitle(a), item: url },
        ],
      },
    ],
  };
}

export default async function ArticlePage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const a = getArticle(slug);
  if (!a) notFound();
  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={ldJson(articleGraph(a))} />
      <ArticleView slug={slug} />
    </>
  );
}
