"use client";

import { useRouter } from "next/navigation";
import Link from "next/link";
import Shell from "@/components/Shell";
import Flashcard from "@/components/Flashcard";
import { useEffect, useState } from "react";
import { HeartIcon } from "@/components/Icons";
import { ARTICLES } from "@/data/articles";
import { getSkill, SKILLS } from "@/data/skills";
import { loadProfile, toggleFavorite } from "@/lib/profile";

export default function SkillView({ id }: { id: string }) {
  const router = useRouter();
  const skill = getSkill(id);
  const [fav, setFav] = useState(false);
  useEffect(() => setFav(!!loadProfile().favorites?.includes(id)), [id]);
  const reads = ARTICLES.filter((a) => a.skills?.includes(id)).slice(0, 3);

  if (!skill) {
    return (
      <Shell>
        <p>That skill wasn&apos;t found.</p>
        <Link href="/skills" className="btn btn-coral mt-4">
          Back to skills
        </Link>
      </Shell>
    );
  }

  const i = SKILLS.findIndex((s) => s.id === skill.id);
  const next = SKILLS[(i + 1) % SKILLS.length];

  return (
    <Shell>
      <div className="mx-auto w-full max-w-lg">
        <h1 className="sr-only">{skill.name}: DBT skill card</h1>
        <Flashcard
          skill={skill}
          backLabel="← Skills"
          onBack={() => router.push("/skills")}
          onNext={() => router.push(`/skills/${next.id}`)}
        />
        <div className="mt-3 grid grid-cols-[1fr_auto] gap-3">
          <Link href={`/chat?q=${encodeURIComponent(`Help me practice ${skill.name}`)}`} className="btn btn-dark">
            Practice this with Chirp
          </Link>
          <button
            onClick={() => setFav(!!toggleFavorite(skill.id).favorites?.includes(skill.id))}
            aria-pressed={fav}
            aria-label={fav ? "Remove from my coping kit" : "Save to my coping kit"}
            title={fav ? "In your coping kit" : "Save to your coping kit"}
            className={`btn w-14 !px-0 border border-hair ${fav ? "bg-p-blush text-coral-ink" : "bg-white text-ink"}`}
          >
            <HeartIcon filled={fav} className="h-6 w-6" />
          </button>
        </div>
        <Link href={`/skills/print?ids=${skill.id}`} className="mt-3 block text-center text-sm font-bold text-purple underline">
          🖨 Print this cue card
        </Link>
        {reads.length > 0 && (
          <section className="mt-8">
            <h2 className="text-xl">Read more</h2>
            <ul className="card mt-3 divide-y divide-hair overflow-hidden">
              {reads.map((a) => (
                <li key={a.slug}>
                  <Link href={`/learn/${a.slug}`} className="flex items-center justify-between gap-2 px-4 py-3 font-bold hover:bg-page">
                    {a.title}
                  </Link>
                </li>
              ))}
            </ul>
          </section>
        )}
      </div>
    </Shell>
  );
}
