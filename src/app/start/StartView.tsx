"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import DailySignup from "@/components/DailySignup";
import Mascot from "@/components/Mascot";
import { TrialDays, TrialText } from "@/components/Offer";
import { CheckIcon } from "@/components/Icons";
import { useMember } from "@/lib/useMember";
import { track } from "@/lib/track";

type Step = { tint: string; ink: string; title: string; lead: string; body: React.ReactNode };

const STEPS: Step[] = [
  {
    tint: "#F1EAFF",
    ink: "#6B3FD4",
    title: "Tell Chirp what's going on",
    lead: "Type it in your own words, any time of day. Chirp listens first, asks a question or two, then suggests a skill that fits.",
    body: (
      <div className="space-y-2 text-[0.95rem] leading-[1.35]" aria-label="A sample chat">
        <p className="ml-auto max-w-[85%] rounded-[18px] rounded-br-md bg-purple px-4 py-2.5 text-white">My friend left me on read and I can&apos;t stop thinking about it.</p>
        <p className="max-w-[85%] rounded-[18px] rounded-bl-md bg-white px-4 py-2.5">That waiting feeling is hard. Want to check the facts together? What do you actually know so far?</p>
        <p className="ml-auto max-w-[85%] rounded-[18px] rounded-br-md bg-purple px-4 py-2.5 text-white">Only that they haven&apos;t answered yet.</p>
      </div>
    ),
  },
  {
    tint: "#FFF8DC",
    ink: "#8A6100",
    title: "Practice a skill, one step at a time",
    lead: "Chirp walks you through the skill right there in the chat, with quick tools and skill cards to come back to later.",
    body: (
      <>
        <ul className="grid gap-2">
          {[
            ["🌊", "Calm down fast", "TIPP, paced breathing and other ways through the hardest minutes"],
            ["🎚️", "Turn down big feelings", "Name it, check the facts and choose what to do with it"],
            ["🔗", "Figure out what happened", "A chain analysis, link by link, so next time goes better"],
          ].map(([e, t, d]) => (
            <li key={t} className="flex items-center gap-3 rounded-[18px] bg-white px-3 py-2.5">
              <span className="text-2xl" aria-hidden>
                {e}
              </span>
              <span className="leading-[1.3]">
                <b className="block">{t}</b>
                <span className="text-sm text-soft">{d}</span>
              </span>
            </li>
          ))}
        </ul>
        <p className="mt-3 text-sm leading-[1.35] text-soft">You don&apos;t need to know DBT. Chirp uses plain, everyday words unless you ask for DBT terms.</p>
      </>
    ),
  },
  {
    tint: "#E6F7EE",
    ink: "#187A4A",
    title: "Private, safe and on your side",
    lead: "Chirp is built for hard moments, so it keeps things simple and private.",
    body: (
      <ul className="space-y-2">
        {[
          "Every chat starts fresh and is never saved.",
          "No ads and no third-party trackers, ever.",
          "Help now is one tap away on every page, with real people to call or text.",
          "A skills coach for ages 13 and up. It isn't therapy, and it works well alongside it.",
        ].map((t) => (
          <li key={t} className="flex items-start gap-2 leading-[1.35]">
            <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-[#187A4A]">
              <CheckIcon className="h-4 w-4" />
            </span>
            <span>{t}</span>
          </li>
        ))}
      </ul>
    ),
  },
  {
    tint: "#E8F1FF",
    ink: "#1A56C4",
    title: "Try everything free for 14 days",
    lead: "Then it's $4.99 a month or $49.99 a year. Cancel in Settings before your trial ends and you won't pay a thing.",
    body: (
      <div className="flex flex-col gap-2">
        <Link href="/join/" className="btn btn-primary" onClick={() => track("start", "join")}>
          Start your <TrialDays />-day free trial
        </Link>
        <p className="text-center text-sm leading-[1.35] text-soft">Joining takes about a minute. You add a card, and nothing is charged today.</p>
      </div>
    ),
  },
];

export default function StartView() {
  const member = useMember();
  const [i, setI] = useState(0);
  const [fromApp, setFromApp] = useState(false);
  useEffect(() => setFromApp(new URLSearchParams(location.search).get("from") === "members"), []);
  const s = STEPS[i];
  const last = i === STEPS.length - 1;
  const go = (n: number) => {
    setI(n);
    track("start", `step${n + 1}`);
  };

  return (
    <Shell gated={false} width="medium">
      <div className="mx-auto w-full max-w-xl">
        {member ? (
          <p className="mt-3 rounded-[18px] bg-p-mint px-4 py-3 text-sm leading-[1.35]">
            You&apos;re signed in.{" "}
            <Link href="/lobby/" className="font-extrabold underline">
              Open Chirp
            </Link>{" "}
            to pick up where you left off.
          </p>
        ) : fromApp ? (
          <p className="mt-3 rounded-[18px] bg-p-yellow px-4 py-3 text-sm leading-[1.35]">
            Chat, tools and skill cards are part of a Chirp membership. Here&apos;s a quick look at how it works. Already a member?{" "}
            <Link href="/login/" className="font-extrabold underline">
              Log in
            </Link>
          </p>
        ) : null}

        <div className="mt-3 flex items-center gap-3">
          <Mascot size={48} className="shrink-0" />
          <div>
            <p className="kicker">New to Chirp?</p>
            <h1 className="text-[1.75rem] leading-[1.15] sm:text-[2.1rem]">Here&apos;s how it works</h1>
          </div>
        </div>

        <section className="mt-3 rounded-[28px] p-4 sm:p-6" style={{ background: s.tint }} aria-live="polite" aria-labelledby="step-title">
          <p className="text-sm font-extrabold" style={{ color: s.ink }}>
            Step {i + 1} of {STEPS.length}
          </p>
          <h2 id="step-title" className="mt-1 text-[1.45rem] leading-[1.2] sm:text-[1.7rem]">
            <TrialText>{s.title}</TrialText>
          </h2>
          <p className="mt-1.5 leading-[1.35] text-soft"><TrialText>{s.lead}</TrialText></p>
          <div className="mt-3">{s.body}</div>
        </section>

        <div className="sticky bottom-0 z-10 -mx-4 mt-3 flex items-center gap-3 border-t border-hair bg-page px-4 py-2.5 sm:static sm:mx-0 sm:border-0 sm:px-0">
          <button type="button" onClick={() => go(i - 1)} disabled={i === 0} className="btn btn-secondary !w-auto px-5">
            Back
          </button>
          <div className="flex flex-1 justify-center gap-2" role="group" aria-label="Steps">
            {STEPS.map((x, n) => (
              <button
                key={x.title}
                type="button"
                onClick={() => go(n)}
                aria-label={`Step ${n + 1}: ${x.title}`}
                aria-current={n === i ? "step" : undefined}
                className={`h-3 rounded-full ${n === i ? "w-7 bg-purple" : "w-3 bg-hair"}`}
              />
            ))}
          </div>
          {last ? (
            <Link href="/join/" className="btn btn-primary !w-auto px-5">
              Join
            </Link>
          ) : (
            <button type="button" onClick={() => go(i + 1)} className="btn btn-primary !w-auto px-5">
              Next
            </button>
          )}
        </div>
        {!last && (
          <p className="mt-3 text-center text-sm">
            <Link href="/join/" className="font-extrabold text-purple underline">
              Skip ahead and start my free trial
            </Link>
          </p>
        )}

        <DailySignup source="how-it-works" className="mt-10" />

        <section className="mt-10">
          <h2 className="text-xl leading-[1.2]">Free for everyone, no account needed</h2>
          <ul className="mt-3 grid gap-3 sm:grid-cols-3">
            {[
              ["/learn/", "📚", "Articles", "Plain-language guides to DBT skills, free to read and share"],
              ["/practice/", "🫧", "Tips and breathing", "Quick tips and a breathing pacer you can use right now"],
              ["/help/", "🛟", "Help now", "Crisis lines and quick steps for what you're feeling"],
            ].map(([href, e, t, d]) => (
              <li key={href}>
                <Link href={href} className="card flex h-full flex-col gap-1 p-4 hover:border-[#d9d6ce]">
                  <span className="text-2xl" aria-hidden>
                    {e}
                  </span>
                  <b>{t}</b>
                  <span className="text-sm leading-[1.35] text-soft">{d}</span>
                </Link>
              </li>
            ))}
          </ul>
          <p className="mt-4 text-sm leading-[1.35] text-soft">
            Still have questions? Read the{" "}
            <Link href="/faq/" className="font-bold text-purple underline">
              FAQ
            </Link>{" "}
            or email{" "}
            <a href="mailto:support@playchirp.com" className="font-bold text-purple underline">
              support@playchirp.com
            </a>
            , and a real person will write back.
          </p>
        </section>
      </div>
    </Shell>
  );
}
