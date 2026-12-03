"use client";

// The buy page for Gift Chirp (/gift, one person) and group codes (/groups, clinicians and programs).

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { CheckIcon } from "@/components/Icons";
import { GIFT_PRICE, giftCampaignOn, giftPost } from "@/lib/gift";
import { track } from "@/lib/track";

type Kind = "gift" | "group";
type Plan = "monthly" | "yearly";

const COPY = {
  gift: {
    steps: [
      { n: "1", tint: "bg-p-yellow", title: "Pick a plan and save your card", text: "Nothing is charged today. You're the billing contact, so every receipt comes to you." },
      { n: "2", tint: "bg-p-lilac", title: "Send it or print it", text: "We can email the gift with your note, or you can hand over a printed gift card." },
      { n: "3", tint: "bg-p-mint", title: "They open it and start practicing", text: "Billing starts the day they open it, and it goes to you. They never see a bill." },
    ],
    faq: [
      { q: "Who gets the billing emails?", a: "You do. Receipts, card reminders and renewal notices go only to you. The person you gave Chirp to only hears from Chirp about the app itself." },
      { q: "Will I see what they write or practice?", a: "No. Chats start fresh every time and are never saved, and Chirp never shows a gift giver anyone's chats, moods or progress." },
      { q: "When am I charged?", a: "Not when you buy. Your first payment is the day they open the gift, and then it renews at the plan you chose until you cancel." },
      { q: "Can I stop paying later?", a: "Yes. Your private gift page has a Billing button where you can change your card or cancel anytime. They keep Chirp until the end of the period you paid for." },
      { q: "Who can receive Chirp?", a: "Anyone 13 or older. Chirp is not for children under 13, and everyone confirms their age when they open a gift. Chirp is a skills app, not therapy or a crisis service." },
      { q: "Can I give Chirp to more than one person?", a: "Yes. Each gift is for one person, so start a new gift for each person you'd like to give Chirp to. Each one gets its own code and gift page." },
    ],
  },
  group: {
    steps: [
      { n: "1", tint: "bg-p-yellow", title: "Save your card and get your codes", text: "Nothing is charged today. You're the billing contact for your whole group." },
      { n: "2", tint: "bg-p-lilac", title: "Hand one code to each person", text: "Give codes to clients or group members as they sign up. Print them or copy an invite." },
      { n: "3", tint: "bg-p-mint", title: "They join and practice skills", text: "You pay for each person from the day they join. They never see a bill." },
    ],
    faq: [
      { q: "Who is this for?", a: "Counselors, therapists, DBT programs, clinics, schools and community groups that want to cover Chirp for the people they serve, so those people can practice skills between sessions." },
      { q: "What do I pay?", a: "The same price as one membership, for each person who has joined with a code: $4.99 a month or $49.99 a year per person. Unused codes cost nothing, and there is no free trial." },
      { q: "What can I see about my members?", a: "Only whether each code has been used, the day it was used, and the label you gave it. Never anyone's email, chats, moods or progress. A member can choose to share progress with you separately." },
      { q: "What if someone leaves the group?", a: "Free up their seat on your private group page. Their access ends, your bill goes down, and the seat gets a fresh code to give someone else." },
      { q: "Who can join?", a: "Anyone 13 or older. Everyone confirms their age when they open a code. Chirp is an educational skills app, not therapy, treatment or a crisis service." },
      { q: "Can we pay by invoice instead of by card?", a: "Yes. Email partners@playchirp.com and we'll set up your codes and bill you by invoice under a partner agreement." },
    ],
  },
} as const;

export default function CoverBuy({ kind }: { kind: Kind }) {
  const STEPS = COPY[kind].steps;
  const FAQ = COPY[kind].faq;
  const [plan, setPlan] = useState<Plan>("yearly");
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [how, setHow] = useState<"email" | "self">("email");
  const [rName, setRName] = useState("");
  const [rEmail, setREmail] = useState("");
  const [message, setMessage] = useState("");
  const [groupName, setGroupName] = useState("");
  const [seats, setSeats] = useState(10);
  const [adult, setAdult] = useState(false);
  const [teen, setTeen] = useState(false);
  const [terms, setTerms] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [note, setNote] = useState("");
  const [campaign, setCampaign] = useState(true);

  useEffect(() => {
    const q = new URLSearchParams(location.search);
    if (q.get("canceled") === "1") setNote("No problem, nothing was saved or charged. You can pick up where you left off below.");
    if (q.get("error") === "checkout") setNote("We couldn't confirm your card just now. Please try again, or email support@playchirp.com and we'll sort it out.");
    setCampaign(giftCampaignOn());
  }, []);

  const price = GIFT_PRICE[plan];
  const emailOk = /\S+@\S+\.\S+/.test(email);
  const ready =
    name.trim().length > 0 &&
    emailOk &&
    adult &&
    teen &&
    terms &&
    !busy &&
    (kind === "group" ? seats >= 1 && seats <= 500 : how === "self" || /\S+@\S+\.\S+/.test(rEmail));

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    if (!ready) return;
    setBusy(true);
    setError("");
    track(`gift_submit_${kind}`);
    const r = await giftPost<{ url?: string }>("buy", {
      kind,
      plan,
      name,
      email,
      adult,
      teen,
      terms,
      recipientName: kind === "gift" ? rName : "",
      recipientEmail: kind === "gift" && how === "email" ? rEmail : "",
      message: kind === "gift" ? message : "",
      groupName: kind === "group" ? groupName : "",
      seats: kind === "group" ? seats : 1,
    });
    if (r.url) location.href = r.url;
    else {
      setError(r.error || "Something went wrong. Please try again.");
      setBusy(false);
    }
  }

  return (
    <Shell gated={false} hideNav width="wide">
      {/* Hero */}
      <section className="pb-10 pt-4 text-center sm:pt-8">
        {kind === "gift" && campaign && <span className="chip bg-p-yellow px-4">🎁 Gift Chirp this December</span>}
        {kind === "group" && <span className="chip bg-p-sky px-4">For counselors, programs and groups</span>}
        <div className="relative mx-auto mt-3 w-fit">
          <Mascot size={120} />
          <span className="absolute -bottom-1 -right-4 text-5xl" aria-hidden>
            {kind === "gift" ? "🎁" : "👥"}
          </span>
        </div>
        <h1 className="mx-auto mt-3 max-w-3xl text-[2.3rem] leading-[1.05] sm:text-[3.6rem]">
          {kind === "gift" ? "Give someone skills for big feelings." : "Cover Chirp for the people you serve."}
        </h1>
        <p className="mx-auto mt-3 max-w-xl text-lg text-soft">
          {kind === "gift"
            ? "You pay for their Chirp, and they simply use it. Every bill and receipt comes to you, so they only ever hear from Chirp about practicing skills."
            : "Invite your clients or group members with codes. You handle billing, and they practice DBT skills between sessions without ever seeing a bill."}
        </p>
        <div className="mx-auto mt-5 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <a href="#give" className="btn btn-primary sm:!w-auto sm:px-8">
            {kind === "gift" ? "Give Chirp to someone" : "Get codes for your group"}
          </a>
        </div>
        <ul className="mt-5 flex flex-wrap justify-center gap-2" aria-label="Highlights">
          {(kind === "gift" ? ["No charge until it's opened", "Bills go to you", "Their chats stay private", "Ages 13+"] : ["Pay only for people who join", "Bills go to you", "Chats stay private", "Ages 13+"]).map((t) => (
            <li key={t} className="chip h-9 border border-hair bg-white px-4 text-sm">
              {t}
            </li>
          ))}
        </ul>
      </section>

      {/* How it works */}
      <section className="pb-10">
        <h2 className="text-center text-[1.9rem] leading-tight sm:text-[2.4rem]">{kind === "gift" ? "How a gift works" : "How group codes work"}</h2>
        <ol className="mt-6 grid gap-3 md:grid-cols-3">
          {STEPS.map((s) => (
            <li key={s.n} className={`rounded-[24px] p-5 ${s.tint}`}>
              <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white font-display text-lg font-extrabold">{s.n}</span>
              <h3 className="mt-3 font-display text-xl font-extrabold leading-tight">{s.title}</h3>
              <p className="mt-1 text-soft">{s.text}</p>
            </li>
          ))}
        </ol>
        <div className="mt-3 rounded-[24px] bg-p-blush p-5">
          <h3 className="font-display text-xl font-extrabold leading-tight">{kind === "gift" ? "Their practice stays theirs" : "Your members' practice stays theirs"}</h3>
          <p className="mt-1 text-soft">
            {kind === "gift"
              ? "Paying for Chirp never lets you see someone's chats, moods or progress. Chats start fresh every time and are never saved."
              : "You see only whether each code has been used and when. Never anyone's email, chats, moods or progress. Chats start fresh every time and are never saved."}
          </p>
        </div>
      </section>

      {/* Form */}
      <section id="give" className="mx-auto w-full max-w-xl scroll-mt-6 pb-10">
        {note && <p className="mt-4 rounded-[16px] bg-p-yellow px-4 py-3 text-sm">{note}</p>}

        <form onSubmit={submit} className="card flex flex-col gap-4 p-5 sm:p-7">
          <div>
            <p className="label">1. {kind === "gift" ? "Choose their plan" : "Choose the plan for each person"}</p>
            <div className="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Plan">
              {(["yearly", "monthly"] as const).map((p) => {
                const on = p === plan;
                return (
                  <button
                    key={p}
                    type="button"
                    role="radio"
                    aria-checked={on}
                    onClick={() => setPlan(p)}
                    className={`relative flex flex-col rounded-[18px] border-2 p-3.5 text-left ${on ? "border-purple bg-p-lilac" : "border-hair bg-white"}`}
                  >
                    {p === "yearly" && <span className="chip absolute -top-3 right-3 bg-yellow">Save 16%</span>}
                    <span className="flex items-center justify-between">
                      <span className={`font-extrabold ${on ? "text-purple" : ""}`}>{p === "yearly" ? "Yearly" : "Monthly"}</span>
                      <span className={`flex h-6 w-6 items-center justify-center rounded-full ${on ? "bg-purple text-white" : "border border-hair"}`}>{on && <CheckIcon className="h-4 w-4" />}</span>
                    </span>
                    <span className="mt-1">
                      <span className="font-display text-2xl font-extrabold">{GIFT_PRICE[p].label}</span>
                      <span className="text-sm text-soft">/{p === "yearly" ? "year" : "month"}</span>
                    </span>
                    <span className="text-xs text-soft">{kind === "group" ? "Per person who joins" : "Renews until you cancel"}</span>
                  </button>
                );
              })}
            </div>
          </div>

          <div>
            <p className="label">2. You, the billing contact</p>
            <label className="block">
              <span className="text-sm font-bold">{kind === "gift" ? "Your first name (shown on the gift)" : "Your name"}</span>
              <input value={name} onChange={(e) => setName(e.target.value)} maxLength={60} className="field mt-1" autoComplete="given-name" required />
            </label>
            <label className="mt-3 block">
              <span className="text-sm font-bold">Your email</span>
              <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="field mt-1" required />
              <span className="mt-1 block text-xs text-soft">Receipts and your private {kind === "gift" ? "gift" : "group"} page link go here.</span>
            </label>
          </div>

          {kind === "gift" ? (
            <div>
              <p className="label">3. How should they get it?</p>
              <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label="How should they get it?">
                {(
                  [
                    ["email", "Email it to them now"],
                    ["self", "I'll give it myself"],
                  ] as const
                ).map(([v, label]) => (
                  <button
                    key={v}
                    type="button"
                    role="radio"
                    aria-checked={how === v}
                    onClick={() => setHow(v)}
                    className={`min-h-11 rounded-[14px] border-2 px-3 py-2 text-sm font-extrabold ${how === v ? "border-purple bg-p-lilac text-purple" : "border-hair bg-white"}`}
                  >
                    {label}
                  </button>
                ))}
              </div>
              <label className="mt-3 block">
                <span className="text-sm font-bold">Their first name (optional)</span>
                <input value={rName} onChange={(e) => setRName(e.target.value)} maxLength={40} className="field mt-1" />
              </label>
              {how === "email" ? (
                <label className="mt-3 block">
                  <span className="text-sm font-bold">Their email</span>
                  <input type="email" value={rEmail} onChange={(e) => setREmail(e.target.value)} className="field mt-1" required />
                </label>
              ) : (
                <p className="mt-2 text-xs text-soft">You&apos;ll get a code and a printable gift card. You can also email it from your gift page on the day you choose.</p>
              )}
              <label className="mt-3 block">
                <span className="text-sm font-bold">A note from you (optional)</span>
                <textarea value={message} onChange={(e) => setMessage(e.target.value)} maxLength={400} rows={2} className="field mt-1 !h-auto py-2" placeholder="Thought you might like this. Love you!" />
              </label>
            </div>
          ) : (
            <div>
              <p className="label">3. Your group</p>
              <label className="block">
                <span className="text-sm font-bold">Practice, program or group name (optional)</span>
                <input value={groupName} onChange={(e) => setGroupName(e.target.value)} maxLength={60} className="field mt-1" placeholder="Sunrise Counseling" />
                <span className="mt-1 block text-xs text-soft">Members see &ldquo;Provided by&rdquo; this name in their settings.</span>
              </label>
              <label className="mt-3 block">
                <span className="text-sm font-bold">How many codes to start with</span>
                <input type="number" min={1} max={500} value={seats} onChange={(e) => setSeats(Math.max(0, Math.min(500, Number(e.target.value) || 0)))} className="field mt-1" />
                <span className="mt-1 block text-xs text-soft">You can add more codes anytime. Unused codes cost nothing.</span>
              </label>
            </div>
          )}

          <div className="space-y-3">
            <label className="flex items-start gap-3">
              <input type="checkbox" checked={adult} onChange={(e) => setAdult(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
              <span className="font-bold">I am 18 or older and I&apos;m the one paying</span>
            </label>
            <label className="flex items-start gap-3">
              <input type="checkbox" checked={teen} onChange={(e) => setTeen(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
              <span className="font-bold">
                {kind === "gift" ? "The person I'm giving Chirp to is 13 or older" : "Everyone I give a code to is 13 or older, and I'm allowed to pay for this group"}
              </span>
            </label>
            <label className="flex items-start gap-3">
              <input type="checkbox" checked={terms} onChange={(e) => setTerms(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
              <span>
                I agree to the{" "}
                <Link href="/terms" className="font-bold text-purple underline">Terms of Use</Link> and{" "}
                <Link href="/privacy" className="font-bold text-purple underline">Privacy Policy</Link>. I understand Chirp is not a medical app, therapy or an emergency service.
              </span>
            </label>
          </div>

          {error && <p role="alert" className="rounded-[14px] bg-p-blush px-4 py-3 text-sm font-bold text-coral-ink">{error}</p>}

          <button type="submit" disabled={!ready} className="btn btn-primary">
            {busy ? "One moment…" : "Save my card securely"}
          </button>
          <p className="text-center text-xs text-soft">
            {kind === "gift"
              ? `Nothing is charged today. Your first ${price.label} payment is the day they open the gift, then ${price.per === "a year" ? "yearly" : "monthly"} until you cancel. Cards are handled securely by Stripe.`
              : `Nothing is charged today. You pay ${price.label} ${price.per} for each person who joins with a code, starting the day they join. Cards are handled securely by Stripe.`}
          </p>
        </form>

        <p className="mt-4 text-center text-sm">
          {kind === "gift" ? "Got a gift from someone?" : "Got a code from your group?"}{" "}
          <Link href="/redeem" className="font-extrabold text-purple underline">Open it here</Link>
          <span className="mx-2 text-hair">|</span>
          {kind === "gift" ? "Already gave Chirp?" : "Already have codes?"}{" "}
          <Link href="/sponsor" className="font-extrabold text-purple underline">{kind === "gift" ? "Your gift page" : "Your group page"}</Link>
        </p>
      </section>

      {/* FAQ */}
      <section className="mx-auto w-full max-w-3xl pb-12">
        <h2 className="text-center text-[1.9rem] leading-tight sm:text-[2.4rem]">{kind === "gift" ? "Questions about gifts" : "Questions about group codes"}</h2>
        <div className="mt-5 grid gap-2">
          {FAQ.map((f) => (
            <details key={f.q} className="card px-5 py-3.5">
              <summary className="cursor-pointer list-none font-extrabold">{f.q}</summary>
              <p className="mt-2 text-soft">{f.a}</p>
            </details>
          ))}
        </div>
      </section>
    </Shell>
  );
}
