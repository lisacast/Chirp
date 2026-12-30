"use client";

import Link from "next/link";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import ChatDemo from "@/components/ChatDemo";
import JoinDemo from "@/components/JoinDemo";
import { PLANS } from "@/components/PlanPicker";
import { CheckIcon } from "@/components/Icons";
import { useEffect, useState } from "react";
import { giftCampaignOn } from "@/lib/gift";
import { usePhase } from "@/lib/offer";
import { TrialDays, TrialText } from "@/components/Offer";
import TalkDemo from "@/components/TalkDemo";
import ProductHuntBadge from "@/components/ProductHuntBadge";
import DailySignup from "@/components/DailySignup";

export default function Welcome() {
  const perks = [
    { tint: "#F1EAFF", art: "💬", title: "A guide who really listens", text: "Say what's going on in your own words. Chirp helps you understand it and find a skill that fits." },
    { tint: "#FFF8DC", art: "🎭", title: "Practice hard conversations", text: "Rehearse the talk you're dreading before you have it for real." },
    { tint: "#FFEAF1", art: "🌊", title: "Calm down in a minute or two", text: "Quick, hands-on ways to get through the hardest moments." },
    { tint: "#E6F7EE", art: "🌱", title: "Grow a little every day", text: "Short daily steps and small wins that add up over time." },
  ];

  const phase = usePhase();
  const [gift, setGift] = useState(false);
  useEffect(() => setGift(giftCampaignOn()), [phase]);

  return (
    <Shell gated={false} hideNav width="wide">
      {gift && (
        <Link
          href="/gift"
          className="mt-3 flex items-center gap-3 rounded-[20px] bg-p-yellow px-4 py-3 text-left hover:brightness-[0.98] sm:justify-center"
        >
          <span className="text-3xl" aria-hidden>
            🎁
          </span>
          <span className="text-sm sm:text-base">
            <b>Gift Chirp this December.</b> Give someone a friendly guide for stress and big feelings, in a space that&apos;s all their own.
          </span>
          <span className="chip hidden shrink-0 bg-white sm:inline-flex">Give Chirp</span>
        </Link>
      )}
      {phase === "january" && (
        <Link
          href="/mental-wellness-month/"
          className="mt-3 flex items-center gap-3 rounded-[20px] bg-p-sky px-4 py-3 text-left leading-[1.35] hover:brightness-[0.98] sm:justify-center"
        >
          <span className="text-3xl" aria-hidden>
            🧰
          </span>
          <span className="text-sm sm:text-base">
            <b>Tools for 2027.</b> January is Mental Wellness Month. Join this month and your first 30 days are free.
          </span>
          <span className="chip hidden shrink-0 bg-white sm:inline-flex">See the tools</span>
        </Link>
      )}
      {/* Hero */}
      <section className="pb-12 pt-6 text-center sm:pt-10">
        <Mascot size={150} className="mx-auto" />
        <h1 className="mx-auto mt-4 max-w-3xl text-[2.5rem] leading-[1.05] sm:text-[4rem]">Skills for big feelings, any time.</h1>
        <p className="mx-auto mt-4 max-w-xl text-lg text-soft">
          Chirp is a friendly guide that helps you practice DBT skills for stress, emotions and relationships, one small step at a time.
        </p>
        <div className="mx-auto mt-6 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <Link href="/join" className="btn btn-primary sm:!w-auto sm:px-8">
            Start your <TrialDays />-day free trial
          </Link>
          <a href="#demo" className="btn btn-secondary sm:!w-auto sm:px-8">
            See a conversation
          </a>
        </div>
        <p className="mt-3 text-sm text-soft">Free for <TrialDays /> days, then $4.99 a month. Cancel anytime in Settings.</p>
        <ul className="mt-6 flex flex-wrap justify-center gap-2" aria-label="Highlights">
          {["Ages 13+", "No ads", "Chats are never saved", "No download needed"].map((t) => (
            <li key={t} className="chip h-9 border border-hair bg-white px-4 text-sm">
              {t}
            </li>
          ))}
        </ul>
      </section>

      {/* Sample conversation */}
      <section id="demo" className="scroll-mt-6 pb-14">
        <div className="grid items-center gap-8 rounded-[32px] bg-p-sky p-5 sm:p-10 md:grid-cols-[1fr_1.05fr]">
          <div className="text-center md:text-left">
            <span className="chip bg-white">A typical chat</span>
            <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.6rem]">Like texting a wise friend.</h2>
            <p className="mt-3 text-soft">
              Chirp listens first, then walks you through a skill that fits, one small step at a time. Here, a friend&apos;s silence turns into a quick round of Check the Facts.
            </p>
            <ul className="mx-auto mt-5 max-w-sm space-y-2 text-left md:mx-0">
              {["Every chat starts fresh. Nothing you say is saved.", "Sticks to feelings, stress and relationships.", "Points you to real people right away if you're in crisis."].map((t) => (
                <li key={t} className="flex items-start gap-2">
                  <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-purple">
                    <CheckIcon className="h-4 w-4" />
                  </span>
                  <span>{t}</span>
                </li>
              ))}
            </ul>
          </div>
          <ChatDemo />
        </div>
      </section>

      <TalkDemo className="mb-14" />

      {/* What you get */}
      <section className="pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Real skills for everyday moments</h2>
        <p className="mx-auto mt-2 max-w-lg text-center text-soft">For stress at school or work, friend and family drama, and the feelings that come with them.</p>
        <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {perks.map((c) => (
            <div key={c.title} className="flex flex-col rounded-[26px] p-6" style={{ background: c.tint }}>
              <span className="text-5xl" aria-hidden>
                {c.art}
              </span>
              <h3 className="mt-4 font-display text-xl font-extrabold leading-tight">{c.title}</h3>
              <p className="mt-1 text-soft">{c.text}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Joining */}
      <section className="pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Joining takes about a minute</h2>
        <p className="mx-auto mb-8 mt-2 max-w-lg text-center text-soft">Three quick steps on any phone or computer, and you&apos;re in. You won&apos;t be charged during your <TrialDays />-day trial.</p>
        <JoinDemo />
      </section>

      {/* Pricing */}
      <section id="pricing" className="scroll-mt-6 pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Simple pricing</h2>
        <p className="mx-auto mt-2 max-w-lg text-center text-soft">Try everything free for <TrialDays /> days. Cancel anytime before the trial ends and you won&apos;t pay a thing.</p>
        <div className="mx-auto mt-8 grid max-w-3xl gap-4 md:grid-cols-2">
          {PLANS.map((p) => (
            <div key={p.id} className={`relative flex flex-col rounded-[28px] p-6 sm:p-8 ${p.badge ? "bg-ink text-white" : "card"}`}>
              {p.badge && <span className="chip absolute right-5 top-5 bg-yellow text-ink">{p.badge}</span>}
              <span className="font-extrabold">{p.name}</span>
              <span className="mt-2">
                <span className="font-display text-5xl font-extrabold">{p.price}</span>
                <span className={p.badge ? "text-white/70" : "text-soft"}>{p.per}</span>
              </span>
              <span className={`text-sm ${p.badge ? "text-white/70" : "text-soft"}`}>{p.note}</span>
              <ul className="mt-5 space-y-2 text-sm">
                {["14 days free to start", "Everything in Chirp, unlimited", "Cancel anytime in a couple of taps"].map((t) => (
                  <li key={t} className="flex items-center gap-2">
                    <CheckIcon className={`h-4 w-4 ${p.badge ? "text-yellow" : "text-purple"}`} /> <TrialText>{t}</TrialText>
                  </li>
                ))}
              </ul>
              <Link href={`/join?plan=${p.id}`} className="btn btn-primary mt-6">
                Start free trial
              </Link>
            </div>
          ))}
        </div>
        <p className="mx-auto mt-5 max-w-lg text-center text-sm text-soft">
          Secure checkout by Stripe. Nothing is charged today, and your welcome email shows the exact date your trial ends.
        </p>
      </section>

      {/* What Chirp helps with (plain answers for search and AI assistants) */}
      <section className="pb-14" aria-labelledby="dbt-app">
        <h2 id="dbt-app" className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">A DBT skills app that meets you in the moment</h2>
        <p className="mx-auto mt-3 max-w-2xl text-center text-lg text-soft">
          DBT (Dialectical Behavior Therapy) teaches practical skills for intense emotions. Chirp is your DBT skills coach: tell it what&apos;s happening and it guides you through the skill that fits, step by step.
        </p>
        <div className="mt-7 grid gap-4 md:grid-cols-3">
          {[
            { tint: "#FFF8DC", ink: "#8A6100", t: "Emotion regulation", d: "Name what you feel, check the facts and turn the intensity down, so a feeling doesn't run your whole day.", href: "/learn/check-the-facts", link: "How to check the facts" },
            { tint: "#FFEAF1", ink: "#C0254F", t: "Distress tolerance", d: "Get through the hardest minutes without making things worse, with TIPP, paced breathing and self-soothing.", href: "/learn/tipp-skills", link: "Try the TIPP skills" },
            { tint: "#F1EAFF", ink: "#6B3FD4", t: "Chain analysis", d: "Trace a tough moment link by link, find where it turned, and pick a skill to break the chain next time.", href: "/learn/chain-analysis", link: "Do a chain analysis" },
          ].map((c) => (
            <Link key={c.t} href={c.href} className="flex flex-col rounded-[26px] p-6 hover:ring-2 hover:ring-inset" style={{ background: c.tint, ["--tw-ring-color" as string]: c.ink }}>
              <h3 className="font-display text-xl font-extrabold leading-tight" style={{ color: c.ink }}>{c.t}</h3>
              <p className="mt-1 flex-1 text-soft">{c.d}</p>
              <span className="mt-3 font-extrabold" style={{ color: c.ink }}>{c.link} →</span>
            </Link>
          ))}
        </div>
        <p className="mt-6 text-center">
          <Link href="/learn" className="btn btn-secondary !w-auto px-6">
            Read free guides to every DBT skill
          </Link>
        </p>
      </section>

      <DailySignup source="home" className="mb-14" />

      {/* Questions */}
      <section className="mx-auto w-full max-w-2xl pb-14">
        <h2 className="text-center text-[2rem]">Questions</h2>
        <div className="mt-5 space-y-2">
          {[
            ["How much does Chirp cost?", "$4.99 a month or $49.99 a year, after a 14-day free trial. You add a payment method to start the trial, and you can cancel anytime before it ends without being charged."],
            ["Is Chirp therapy?", "No. Chirp is an educational skills app, not a medical service, therapy or an emergency service. It can sit alongside the support you already have."],
            ["Who is Chirp for?", "People 13 and older who want practical ways to handle stress, big emotions and tricky relationships."],
            ["Is what I type private?", "Yes. Every chat starts fresh and is never saved. Your streaks and progress stay on your own device, and your account holds only your email and membership."],
            ["How do I cancel?", "Open Settings in Chirp and tap Manage plan, payment or cancel. Cancel before your 14-day trial ends and you won't be charged. If you cancel later, you keep Chirp until the end of the time you paid for."],
            ["Is there a Chirp app?", "Chirp is a website, so there's nothing to download. You can add a Chirp shortcut to your phone's home screen. It opens the Chirp website, where you log in. iPhone: in Safari, tap Share, then Add to Home Screen. Android: in Chrome, tap ⋮, then Add to Home screen."],
            ["Can Chirp answer any question?", "Chirp sticks to what it does best: feelings, stress, relationships and coping skills. It isn't a search engine or homework helper."],
            ["What if I'm in crisis?", "Call or text 988, text HOME to 741741, or call 911 in an emergency. Help now is always one tap away, and Chirp shows these lines right away if you're in trouble."],
          ].map(([q, a]) => (
            <details key={q} className="card group p-0">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-3 p-4 font-extrabold">
                {q}
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-page group-open:bg-p-lilac group-open:text-purple" aria-hidden>
                  <span className="group-open:hidden">+</span>
                  <span className="hidden group-open:inline">−</span>
                </span>
              </summary>
              <p className="px-4 pb-4 text-soft"><TrialText>{a}</TrialText></p>
            </details>
          ))}
        </div>
      </section>

      {/* For professionals: Chirp Pro (therapists) and Chirp for organizations (Pro+) */}
      <section className="pb-14" aria-labelledby="for-pros">
        <h2 id="for-pros" className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">For therapists and organizations</h2>
        <p className="mx-auto mt-2 max-w-2xl text-center text-soft">Chirp is the DBT skills foundation. These two plans help the people who help others.</p>
        <div className="mx-auto mt-6 grid max-w-4xl gap-4 sm:grid-cols-2">
          <a href="/pro" className="card flex flex-col gap-2 p-5 hover:border-[#d9d6ce]">
            <span className="chip w-max bg-[#e1f3f0] text-[#075e5a]">Chirp Pro</span>
            <span className="font-display text-xl font-extrabold">For therapists, DBT teams and clinics</span>
            <span className="text-soft">Plan skills practice, print handouts, and see the minutes and skills clients practice between sessions. Never their chats.</span>
            <span className="mt-auto pt-2 font-bold text-[#0b7a75]">See Chirp Pro and pricing →</span>
          </a>
          <a href="/plus" className="card flex flex-col gap-2 p-5 hover:border-[#d9d6ce]">
            <span className="chip w-max bg-p-lilac text-purple">For organizations</span>
            <span className="font-display text-xl font-extrabold">For programs, agencies and groups</span>
            <span className="text-soft">Your own co-branded Chirp app, codes for the people you serve and a staff dashboard. Small groups welcome.</span>
            <span className="mt-auto pt-2 font-bold text-purple">Partner with Chirp →</span>
          </a>
        </div>
        <div className="mx-auto mt-4 max-w-4xl text-center">
          <p className="font-bold">Chirp programs for families, schools, frontline teams, workplaces and campuses:</p>
          <div className="mt-2 flex flex-wrap justify-center gap-x-4 gap-y-1">
            {[
              ["/families", "Families"],
              ["/education", "Education"],
              ["/frontline", "Frontline"],
              ["/work", "Work"],
              ["/campus", "Campus"],
              ["/programs", "All programs"],
            ].map(([href, label]) => (
              <a key={href} href={href} className="font-bold text-ink underline decoration-2 underline-offset-4">
                {label}
              </a>
            ))}
          </div>
        </div>
      </section>

      {/* Our story */}
      <section className="pb-14">
        <Link href="/about" className="card mx-auto flex max-w-3xl flex-col items-center gap-4 p-5 text-center hover:border-[#d9d6ce] sm:flex-row sm:text-left">
          <img src="/photos/lisa-davis-sm.webp" alt="" width={80} height={80} className="h-20 w-20 shrink-0 rounded-full object-cover" />
          <span className="flex-1">
            <span className="block font-display text-xl font-extrabold">Why Chirp exists, in its creator&apos;s words</span>
            <span className="block text-soft">A personal letter from Lisa Davis, plus a quick, friendly guide to what DBT is.</span>
          </span>
          <span className="chip bg-p-lilac text-purple">Our story →</span>
        </Link>
      </section>

      {/* Closing */}
      <section className="rounded-[32px] bg-p-lilac p-6 text-center sm:p-12">
        <Mascot size={110} className="mx-auto" />
        <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.6rem]">Feel more in control, starting today.</h2>
        <p className="mx-auto mt-2 max-w-md text-soft">Try every skill, tool and chat free for <TrialDays /> days. Cancel in Settings before your trial ends and you won&apos;t pay a thing.</p>
        <div className="mx-auto mt-6 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <Link href="/join" className="btn btn-primary sm:!w-auto sm:px-8">
            Start your free trial
          </Link>
          <Link href="/login" className="btn btn-secondary sm:!w-auto sm:px-8">
            I already have an account
          </Link>
        </div>
      </section>
      <div className="flex justify-center pt-8">
        <ProductHuntBadge />
      </div>
    </Shell>
  );
}
