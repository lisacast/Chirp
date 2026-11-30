"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { track } from "@/lib/track";
import {
  hasAgreed,
  loadProfile,
  TERMS_VERSION,
  updateProfile,
} from "@/lib/profile";

const MONTHS = [
  "January",
  "February",
  "March",
  "April",
  "May",
  "June",
  "July",
  "August",
  "September",
  "October",
  "November",
  "December",
];
const MIN_AGE = 13;

// Age from birth month and year. When the birth month is the current month we can't
// tell if the birthday has passed yet, so we count it as not yet reached.
function ageFrom(month: number, year: number, now = new Date()): number {
  const m = now.getMonth() + 1;
  return now.getFullYear() - year - (m <= month ? 1 : 0);
}

export default function Welcome() {
  const router = useRouter();
  const [month, setMonth] = useState("");
  const [year, setYear] = useState("");
  const [terms, setTerms] = useState(false);
  const [nickname, setNickname] = useState("");
  const [state, setState] = useState<"loading" | "form" | "blocked">("loading");

  useEffect(() => {
    const p = loadProfile();
    if (p.ageBlocked) setState("blocked");
    else if (hasAgreed(p)) router.replace("/lobby");
    else setState("form");
  }, [router]);

  if (state === "loading") return null;

  const thisYear = new Date().getFullYear();
  const years = Array.from({ length: 100 }, (_, i) => thisYear - i);
  const ready = month !== "" && year !== "" && terms;

  function start(e: React.FormEvent) {
    e.preventDefault();
    if (!ready) return;
    // The birth date is used only here, on the device, and is never saved or sent.
    if (ageFrom(Number(month), Number(year)) < MIN_AGE) {
      try {
        sessionStorage.clear();
      } catch {}
      updateProfile({
        ageBlocked: true,
        nickname: undefined,
        agreedAt: undefined,
      });
      track("age_block");
      setState("blocked");
      return;
    }
    updateProfile({
      agreedAt: new Date().toISOString(),
      termsVersion: TERMS_VERSION,
      nickname: nickname.trim().slice(0, 30) || undefined,
    });
    track("age_pass");
    router.push("/mood");
  }

  if (state === "blocked") {
    return (
      <Shell gated={false} hideNav>
        <div className="mx-auto flex w-full max-w-lg flex-1 flex-col card p-5 sm:p-8">
          <h1 className="text-3xl font-extrabold text-oxford">
            Thanks for stopping by!
          </h1>
          <p className="mt-3 text-ink">
            Chirp is made for people 13 and older, so it isn&apos;t
            available to you yet. We didn&apos;t save anything you entered.
          </p>
          <p className="mt-3 text-ink">
            If something is bothering you, a parent, teacher, school counselor
            or another trusted adult can help.
          </p>
          <p className="mt-6 rounded-2xl border border-hair bg-white p-4 text-sm">
            If you feel unsafe or need to talk to someone right now, call or
            text{" "}
            <a href="tel:988" className="font-bold text-brick">
              988
            </a>
            , text HOME to{" "}
            <a href="sms:741741?&body=HOME" className="font-bold text-brick">
              741741
            </a>
            , or call{" "}
            <a href="tel:911" className="font-bold text-brick">
              911
            </a>{" "}
            in an emergency.
          </p>
          <p className="mt-auto pt-6 text-center text-xs text-muted">
            <Link href="/privacy" className="underline">
              Privacy Policy
            </Link>{" "}
            ·{" "}
            <Link href="/terms" className="underline">
              Terms of Use
            </Link>
          </p>
        </div>
      </Shell>
    );
  }

  const select = "field mt-2";

  const bento = [
    { bg: "#2563EB", fg: "#fff", span: "md:col-span-2", title: "Talk it through with Chirp", text: "Say what's going on in your own words. Chirp listens and suggests skills that fit.", mini: "chat" },
    { bg: "#7B3FF2", fg: "#fff", span: "", title: "Practice hard conversations", text: "Chirp plays the other person so you can rehearse.", mini: "roles" },
    { bg: "#C81E4A", fg: "#fff", span: "", title: "100+ calming tools", text: "Breathing, grounding and timers that take a minute or two.", mini: "tools" },
    { bg: "#FFCD05", fg: "#14121F", span: "md:col-span-2", title: "Streaks, badges and skills bingo", text: "Small wins add up. Everything stays on your device.", mini: "streak" },
  ];

  return (
    <Shell gated={false} hideNav width="wide">
      {/* Hero */}
      <section className="pb-14 pt-6 text-center sm:pt-10">
        <Mascot size={150} className="mx-auto" />
        <h1 className="mx-auto mt-4 max-w-3xl text-[2.5rem] leading-[1.05] sm:text-[4rem]">Skills for big feelings, any time.</h1>
        <p className="mx-auto mt-4 max-w-xl text-lg text-soft">
          Chirp is a friendly guide that helps you practice DBT skills for stress, emotions and relationships, one small step at a time.
        </p>
        <div className="mx-auto mt-6 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <a href="#start" className="btn btn-primary sm:!w-auto sm:px-8">
            Get started
          </a>
          <a href="#how" className="btn btn-secondary sm:!w-auto sm:px-8">
            See how it works
          </a>
        </div>
        <ul className="mt-6 flex flex-wrap justify-center gap-2" aria-label="Highlights">
          {["Ages 13+", "No ads", "No account needed", "Chats are never saved"].map((t) => (
            <li key={t} className="chip h-9 border border-hair bg-white px-4 text-sm">
              {t}
            </li>
          ))}
        </ul>
      </section>

      {/* Choose your path */}
      <section className="grid gap-4 pb-14 md:grid-cols-2" aria-label="Two ways to start">
        {[
          { tint: "#FFEAF1", art: "🌊", tags: ["1 minute", "Right now"], title: "I need to calm down", text: "Quick tools for the hardest moments: breathe, ground yourself and get through it.", href: "#start" },
          { tint: "#F1EAFF", art: "🧠", tags: ["Daily", "Learn and grow"], title: "I want to build skills", text: "A short plan each day, 26 skill cards, guides and a chain analysis worksheet.", href: "#start" },
        ].map((c) => (
          <a key={c.title} href={c.href} className="flex flex-col rounded-[30px] p-6 hover:ring-2 hover:ring-ink/10 sm:p-8" style={{ background: c.tint }}>
            <span className="flex items-start justify-between">
              <span className="text-6xl" aria-hidden>{c.art}</span>
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-white" aria-hidden>→</span>
            </span>
            <span className="mt-4 flex gap-2">
              {c.tags.map((t) => (
                <span key={t} className="chip bg-white">{t}</span>
              ))}
            </span>
            <span className="mt-3 font-display text-2xl font-extrabold leading-tight">{c.title}</span>
            <span className="mt-1 text-soft">{c.text}</span>
          </a>
        ))}
      </section>

      {/* Bento */}
      <section id="how" className="scroll-mt-6 pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">Everything you need for a hard moment</h2>
        <p className="mx-auto mt-2 max-w-lg text-center text-soft">Simple tools, a warm guide and a little encouragement to keep going.</p>
        <div className="mt-8 grid gap-4 md:grid-cols-3">
          {bento.map((b) => (
            <div key={b.title} className={`flex min-h-72 flex-col overflow-hidden rounded-[30px] px-6 pt-6 ${b.span}`} style={{ background: b.bg, color: b.fg }}>
              <h3 className="font-display text-2xl font-extrabold leading-tight">{b.title}</h3>
              <p className="mt-1 max-w-sm opacity-90">{b.text}</p>
              <div className="mt-auto translate-y-3 rounded-t-[20px] bg-white p-4 pb-6 text-ink" aria-hidden>
                {b.mini === "chat" && (
                  <div className="space-y-2 text-sm">
                    <div className="ml-auto w-fit max-w-[80%] rounded-[16px] rounded-br-md bg-[#FFF1B3] px-3 py-2">I&apos;m so stressed about tomorrow</div>
                    <div className="flex items-end gap-2">
                      <Mascot size={26} />
                      <div className="w-fit max-w-[80%] rounded-[16px] rounded-bl-md bg-[#F2F1ED] px-3 py-2">That sounds heavy. Want to try a quick breathing skill first?</div>
                    </div>
                  </div>
                )}
                {b.mini === "roles" && (
                  <div className="flex justify-around">
                    <Mascot size={52} costume="grad" />
                    <Mascot size={52} costume="cap" />
                    <Mascot size={52} costume="crown" />
                  </div>
                )}
                {b.mini === "tools" && (
                  <div className="grid grid-cols-2 gap-2 text-xs font-bold">
                    {["🌬️ Box breathing", "🧊 Cold reset", "🖐️ 5-4-3-2-1", "🌊 Urge surfing"].map((t) => (
                      <span key={t} className="rounded-xl bg-p-blush px-2 py-2">{t}</span>
                    ))}
                  </div>
                )}
                {b.mini === "streak" && (
                  <div className="flex items-center gap-4">
                    <span className="font-display text-3xl font-extrabold">7 days</span>
                    <span className="flex gap-1.5">
                      {["M", "T", "W", "T", "F", "S", "S"].map((d, i) => (
                        <span key={i} className={`flex h-8 w-8 items-center justify-center rounded-full text-xs font-extrabold ${i < 5 ? "bg-p-blush" : "bg-page text-soft"}`}>{i < 5 ? "🔥" : d}</span>
                      ))}
                    </span>
                  </div>
                )}
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* How it works */}
      <section className="pb-14">
        <div className="grid gap-4 md:grid-cols-3">
          {[
            { n: "01", art: "😊", title: "Check in", text: "Pick how you feel. Chirp suggests a skill that fits today." },
            { n: "02", art: "🧘", title: "Practice", text: "Try a tool, flip a skill card or talk it through with Chirp." },
            { n: "03", art: "🏆", title: "Keep growing", text: "Build a streak, earn badges and fill your skills bingo card." },
          ].map((c) => (
            <div key={c.n} className="card flex flex-col items-center p-6 text-center">
              <span className="flex h-20 w-20 items-center justify-center rounded-full bg-p-yellow text-4xl" aria-hidden>{c.art}</span>
              <span className="chip mt-4 bg-page text-soft">#{c.n}</span>
              <h3 className="mt-2 font-display text-xl font-extrabold">{c.title}</h3>
              <p className="mt-1 text-soft">{c.text}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Questions */}
      <section className="mx-auto w-full max-w-2xl pb-14">
        <h2 className="text-center text-[2rem]">Questions</h2>
        <div className="mt-5 space-y-2">
          {[
            ["Is Chirp therapy?", "No. Chirp is an educational skills app, not a medical service, therapy or an emergency service. It can sit alongside the support you already have."],
            ["Who is Chirp for?", "People 13 and older who want practical ways to handle stress, big emotions and tricky relationships."],
            ["Is what I type private?", "Chats start fresh each time and aren't saved. Your streaks and progress stay on your own device."],
            ["What if I'm in crisis?", "Call or text 988, text HOME to 741741, or call 911 in an emergency. The Help button is always one tap away."],
          ].map(([q, a]) => (
            <details key={q} className="card group p-0">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-3 p-4 font-extrabold">
                {q}
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-page group-open:bg-p-lilac group-open:text-purple" aria-hidden>
                  <span className="group-open:hidden">+</span>
                  <span className="hidden group-open:inline">−</span>
                </span>
              </summary>
              <p className="px-4 pb-4 text-soft">{a}</p>
            </details>
          ))}
        </div>
      </section>

      {/* Closing panel with sign-up */}
      <section id="start" className="scroll-mt-6 rounded-[32px] bg-p-lilac p-4 sm:p-10">
        <div className="grid items-center gap-6 lg:grid-cols-[1fr_1.1fr]">
          <div className="px-2 text-center lg:text-left">
            <Mascot size={110} className="mx-auto lg:mx-0" />
            <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.6rem]">Ready when you are.</h2>
            <p className="mt-2 text-soft">Three quick questions and you&apos;re in. No email or password needed.</p>
          </div>
          <div className="card p-5 sm:p-7">
          <form onSubmit={start} className="flex flex-col gap-4">
              <fieldset>
                <legend className="font-extrabold">When were you born?</legend>
                <div className="grid grid-cols-2 gap-3">
                  <label className="block">
                    <span className="sr-only">Birth month</span>
                    <select
                      value={month}
                      onChange={(e) => setMonth(e.target.value)}
                      className={select}
                      required
                    >
                      <option value="">Month</option>
                      {MONTHS.map((m, i) => (
                        <option key={m} value={i + 1}>
                          {m}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="block">
                    <span className="sr-only">Birth year</span>
                    <select
                      value={year}
                      onChange={(e) => setYear(e.target.value)}
                      className={select}
                      required
                    >
                      <option value="">Year</option>
                      {years.map((y) => (
                        <option key={y} value={y}>
                          {y}
                        </option>
                      ))}
                    </select>
                  </label>
                </div>
                <span className="mt-1 block text-xs text-muted">
                  This stays on your device. We don&apos;t save it.
                </span>
              </fieldset>
  
              <label className="block">
                <span className="font-extrabold">
                  What should Chirp call you? (optional)
                </span>
                <input
                  value={nickname}
                  onChange={(e) => setNickname(e.target.value)}
                  maxLength={30}
                  placeholder="A nickname is perfect"
                  className="field mt-2"
                />
                <span className="mt-1 block text-xs text-muted">
                  Please don&apos;t use your full name.
                </span>
              </label>
  
              <label className="flex items-start gap-3">
                <input
                  type="checkbox"
                  checked={terms}
                  onChange={(e) => setTerms(e.target.checked)}
                  className="mt-1 h-5 w-5 shrink-0 accent-purple"
                />
                <span>
                  I agree to the{" "}
                  <Link
                    href="/terms"
                    className="font-bold text-purple underline"
                  >
                    Terms of Use
                  </Link>{" "}
                  and{" "}
                  <Link
                    href="/privacy"
                    className="font-bold text-purple underline"
                  >
                    Privacy Policy
                  </Link>
                  . I understand Chirp is not a medical app, therapy or an
                  emergency service.
                </span>
              </label>
  
              <div className="space-y-3 pt-2">
                <button type="submit" disabled={!ready} className="btn btn-primary">
                  Let&apos;s go
                </button>
                <Link href="/faq" className="btn btn-secondary">
                  Read the FAQ first
                </Link>
              </div>
            </form>
            <p className="mt-5 text-center text-sm text-soft">
              In crisis? Call or text{" "}
              <a href="tel:988" className="font-bold text-coral-ink">988</a> or text HOME to{" "}
              <a href="sms:741741?&body=HOME" className="font-bold text-coral-ink">741741</a>.
            </p>
          </div>
        </div>
      </section>
    </Shell>
  );
}
