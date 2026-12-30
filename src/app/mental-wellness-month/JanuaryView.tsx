"use client";

import Link from "next/link";
import DailySignup from "@/components/DailySignup";
import Mascot from "@/components/Mascot";
import ShareBar from "@/components/ShareBar";
import Shell from "@/components/Shell";
import TalkDemo from "@/components/TalkDemo";
import { TrialDays } from "@/components/Offer";
import { usePhase } from "@/lib/offer";

const WEEKS = [
  { tint: "#E8F1FF", ink: "#1A56C4", when: "Week 1", t: "Slow your body down", d: "When everything speeds up, breathe in for 4 and out for 6. Do it five times before you decide anything.", href: "/learn/how-to-calm-down-fast/", link: "More ways to calm down fast" },
  { tint: "#FFF8DC", ink: "#8A6100", when: "Week 2", t: "Ask what you know for sure", d: "Write down the worry, then only the parts you could prove. The gap between the two is often a relief.", href: "/learn/expecting-the-worst/", link: "When you expect the worst" },
  { tint: "#FFEAF1", ink: "#C0254F", when: "Week 3", t: "Say one kind, honest no", d: "Pick one thing you’d agree to out of guilt. Try “I can’t this time, but thank you for asking me.”", href: "/learn/how-to-set-boundaries/", link: "How to set a boundary kindly" },
  { tint: "#E6F7EE", ink: "#187A4A", when: "Week 4", t: "Talk to yourself like a friend", d: "Catch one harsh thought a day and say it the way you’d say it to someone you love.", href: "/learn/stop-being-hard-on-yourself/", link: "Be less hard on yourself" },
];

const DATES = [
  { day: "Jan 3", t: "International Mind-Body Wellness Day", d: "Take a short walk, stretch or step outside, then notice how your mood is afterward." },
  { day: "Jan 18", t: "Blue Monday, or Brew Monday", d: "“The saddest day of the year” began as a marketing idea, not science. Skip the gloom and have a cup of tea or coffee with a friend." },
  { day: "Jan 23", t: "Maternal Health Awareness Day", d: "Check in on someone who is pregnant or has a new baby. Ask how they’re doing, not only how the baby is." },
];

export default function JanuaryView() {
  const phase = usePhase();
  const on = phase === "january";
  return (
    <Shell gated={false} hideNav width="wide">
      <section aria-labelledby="give" className="mt-3 rounded-[32px] bg-p-sky px-5 pb-7 pt-5 text-center leading-[1.35] sm:mt-5 sm:px-10 sm:pb-9">
        <Mascot size={110} className="mx-auto" />
        <p className="mt-2 font-extrabold text-soft">January is Mental Wellness Month</p>
        <h1 id="give" className="mx-auto mt-1 max-w-3xl text-balance text-[2.4rem] leading-[1.05] sm:text-[3.6rem]">Give someone tools for 2027.</h1>
        <p className="mx-auto mt-4 max-w-xl text-lg text-soft">
          {on
            ? "Know someone who’s had a hard year? Send them this page. If they join in January, their first 30 days are free."
            : "Know someone who’s had a hard year? Send them this page, with four small tools they can start using today."}
        </p>
        <ShareBar title="Tools for 2027, from Chirp" path="/mental-wellness-month/" className="mt-5 justify-center" />
        <p className="mx-auto mt-5 max-w-xl text-soft">
          Want to give them the whole year? <Link href="/gift/" className="font-extrabold text-ink underline decoration-2 underline-offset-4">Gift Chirp</Link> is a membership from you to them, a space that’s all their own.
          {phase !== "after" && " The 30 free days are for people who join on their own."}
        </p>
      </section>

      <section aria-labelledby="you" className="pb-12 pt-10 text-center leading-[1.35]">
        <h2 id="you" className="text-[2rem] leading-tight sm:text-[2.6rem]">Keep some tools for yourself, too</h2>
        <p className="mx-auto mt-3 max-w-xl text-lg text-soft">
          Nobody gets a year without hard moments. You can have a few good tools ready for them, and so can the people you care about.
        </p>
        {phase !== "after" && (
          <p className="mx-auto mt-5 max-w-xl rounded-[22px] bg-p-yellow px-5 py-4 text-lg">
            <b>Join Chirp in January and your first 30 days are free.</b> That’s the whole app, for a whole month, to find what helps you.
          </p>
        )}
        <div className="mx-auto mt-6 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <Link href="/join" className="btn btn-primary sm:!w-auto sm:px-8">
            Start your <TrialDays />-day free trial
          </Link>
          <Link href="/start/" className="btn btn-secondary sm:!w-auto sm:px-8">
            See how Chirp works
          </Link>
        </div>
        {phase !== "after" && (
          <p className="mx-auto mt-3 max-w-xl text-sm text-soft">
            For new members who join January 1 to 31, 2027, Pacific time. You add a card to start. After 30 days it’s $4.99 a month or $49.99 a year until you cancel. Cancel before the 30 days end and you won’t pay a thing.
          </p>
        )}
      </section>

      <TalkDemo className="mb-14" />

      <section aria-labelledby="weeks" className="pb-14 leading-[1.35]">
        <h2 id="weeks" className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Four weeks, four small tools</h2>
        <p className="mx-auto mt-2 max-w-lg text-center text-soft">One thing to practice each week. They’re free to use, whether or not you ever join Chirp.</p>
        <div className="mt-8 grid gap-4 sm:grid-cols-2">
          {WEEKS.map((w) => (
            <Link key={w.t} href={w.href} className="flex flex-col rounded-[26px] p-6 hover:ring-2 hover:ring-inset" style={{ background: w.tint, ["--tw-ring-color" as string]: w.ink }}>
              <span className="text-sm font-extrabold" style={{ color: w.ink }}>{w.when}</span>
              <h3 className="mt-1 font-display text-xl font-extrabold leading-tight">{w.t}</h3>
              <p className="mt-1 flex-1 text-soft">{w.d}</p>
              <span className="mt-3 font-extrabold" style={{ color: w.ink }}>{w.link} →</span>
            </Link>
          ))}
        </div>
      </section>

      <section aria-labelledby="dates" className="mx-auto max-w-3xl pb-14 leading-[1.35]">
        <h2 id="dates" className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Dates worth a kind word</h2>
        <ul className="mt-6 space-y-3">
          {DATES.map((x) => (
            <li key={x.day} className="card flex gap-4 p-5">
              <span className="w-16 shrink-0 font-display text-xl font-extrabold leading-tight">{x.day}</span>
              <span>
                <span className="block font-extrabold">{x.t}</span>
                <span className="block text-soft">{x.d}</span>
              </span>
            </li>
          ))}
        </ul>
      </section>

      <DailySignup source="january" className="mb-10" />

      <p className="mx-auto max-w-2xl text-center text-sm leading-[1.35] text-soft">
        Chirp is an educational skills app for ages 13 and up. It isn’t therapy or a medical service. In crisis, call or text 988, or call 911 in an emergency.
      </p>
    </Shell>
  );
}
