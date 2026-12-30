"use client";

import { TrialText } from "./Offer";
import Link from "next/link";
import { useMemo, useState } from "react";

export interface GuideSearchItem {
  slug: string;
  icon: string;
  title: string;
  summary: string;
  words: string;
}

// Search box for the help guide hub. Matches every word typed against the
// title, summary and keywords of each article.
export default function GuideSearch({ items }: { items: GuideSearchItem[] }) {
  const [q, setQ] = useState("");
  const hits = useMemo(() => {
    const terms = q.toLowerCase().split(/\s+/).filter((t) => t.length > 1);
    if (!terms.length) return [];
    return items.filter((a) => terms.every((t) => a.words.includes(t))).slice(0, 8);
  }, [q, items]);
  return (
    <div className="mb-6">
      <label htmlFor="guide-q" className="sr-only">
        Search the help guide
      </label>
      <input
        id="guide-q"
        type="search"
        value={q}
        onChange={(e) => setQ(e.target.value)}
        placeholder="Search help: cancel, password, breathing, share…"
        className="field h-12 text-base"
        autoComplete="off"
      />
      {q.trim().length > 1 && (
        <div className="mt-2 rounded-[18px] border border-hair bg-white p-2" aria-live="polite">
          {hits.length ? (
            <ul>
              {hits.map((a) => (
                <li key={a.slug}>
                  <Link href={`/guide/${a.slug}/`} className="flex items-start gap-3 rounded-[12px] p-2.5 hover:bg-page">
                    <span className="text-xl" aria-hidden>
                      {a.icon}
                    </span>
                    <span>
                      <span className="block font-extrabold">{a.title}</span>
                      <span className="block text-sm text-soft"><TrialText>{a.summary}</TrialText></span>
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          ) : (
            <p className="p-2.5 text-sm">
              Nothing found for that. Try another word, see the <Link href="/faq/" className="font-bold text-purple underline">FAQ</Link>, or write to support@playchirp.com.
            </p>
          )}
        </div>
      )}
    </div>
  );
}
