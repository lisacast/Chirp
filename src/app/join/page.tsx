"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { TrialDays } from "@/components/Offer";
import PlanPicker, { PLANS, type Plan } from "@/components/PlanPicker";
import { accountPost, forgetAccount } from "@/lib/account";
import { updateProfile } from "@/lib/profile";
import { track, visitInfo } from "@/lib/track";

export default function Join() {
  const [plan, setPlan] = useState<Plan>("monthly");
  const [email, setEmail] = useState("");
  const [pass, setPass] = useState("");
  const [nickname, setNickname] = useState("");
  const [age, setAge] = useState(false);
  const [payer, setPayer] = useState(false);
  const [terms, setTerms] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [canceled, setCanceled] = useState(false);

  useEffect(() => {
    const q = new URLSearchParams(location.search);
    if (q.get("plan") === "yearly") setPlan("yearly");
    setCanceled(q.get("canceled") === "1");
  }, []);

  const p = PLANS.find((x) => x.id === plan)!;
  const missing = [
    !/\S+@\S+\.\S+/.test(email) && "your email",
    pass.length < 8 && "a password of at least 8 characters",
    !age && "the 13 or older box",
    !payer && "the 18 or older box",
    !terms && "the Terms box",
  ].filter(Boolean) as string[];

  async function submit(e: React.FormEvent) {
    e.preventDefault();
    if (busy) return;
    if (missing.length) {
      setError(`Almost there. Please add ${missing.length > 1 ? missing.slice(0, -1).join(", ") + " and " + missing[missing.length - 1] : missing[0]}.`);
      return;
    }
    setBusy(true);
    setError("");
    if (nickname.trim()) updateProfile({ nickname: nickname.trim().slice(0, 30) });
    track("join_submit");
    const r = await accountPost<{ url?: string; next?: string; ok?: boolean }>("signup", { email, password: pass, plan, age13: age, terms, visit: visitInfo() });
    forgetAccount();
    if (r.url) location.href = r.url;
    else if (r.next) location.href = r.next;
    else {
      setError(r.error || "Something went wrong on our side. Please try again, or email support@playchirp.com and we’ll sort it out.");
      setBusy(false);
    }
  }

  return (
    <Shell gated={false} hideNav>
      <div className="mx-auto w-full max-w-lg">
        <div className="text-center">
          <Mascot size={84} className="mx-auto" />
          <h1 className="mt-2 text-[2rem] leading-tight">Start your <span className="whitespace-nowrap"><TrialDays />-day</span> free trial</h1>
          <p className="mt-1 text-soft">Pick a plan, make your account, and you&apos;re in. No download needed, and you can cancel anytime.</p>
        </div>

        {canceled && (
          <p className="mt-4 rounded-[16px] bg-p-yellow px-4 py-3 text-sm">
            No problem, you weren&apos;t charged. You can pick up where you left off below.
          </p>
        )}

        <form onSubmit={submit} className="card mt-5 flex flex-col gap-4 p-5 sm:p-7">
          <div>
            <p className="label">1. Choose a plan</p>
            <PlanPicker value={plan} onChange={setPlan} />
          </div>

          <div>
            <p className="label">2. Make your account</p>
            <label className="block">
              <span className="text-sm font-bold">Email</span>
              <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="field mt-1" required />
            </label>
            <label className="mt-3 block">
              <span className="text-sm font-bold">Password</span>
              <input type="password" autoComplete="new-password" minLength={8} value={pass} onChange={(e) => setPass(e.target.value)} className="field mt-1" required />
              <span className="mt-1 block text-xs text-soft">At least 8 characters.</span>
            </label>
            <label className="mt-3 block">
              <span className="text-sm font-bold">What should Chirp call you? (optional)</span>
              <input value={nickname} onChange={(e) => setNickname(e.target.value)} maxLength={30} placeholder="A nickname is perfect" className="field mt-1" />
              <span className="mt-1 block text-xs text-soft">Stays on your device. Please don&apos;t use your full name.</span>
            </label>
          </div>

          <div className="space-y-3">
            <label className="flex items-start gap-3">
              <input type="checkbox" checked={age} onChange={(e) => setAge(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
              <span className="font-bold">I am 13 or older</span>
            </label>
            <label className="flex items-start gap-3">
              <input type="checkbox" checked={payer} onChange={(e) => setPayer(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
              <span>
                <span className="font-bold">The person paying is 18 or older</span>
                <span className="block text-sm text-soft">Under 18? A parent, guardian or other adult can pay at checkout.</span>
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

          <button type="submit" disabled={busy} className="btn btn-primary">
            {busy ? "One moment…" : "Continue to secure checkout"}
          </button>
          <p className="text-center text-xs text-soft">
            Free for <TrialDays /> days, then {p.price}
            {p.per} until you cancel. You won&apos;t be charged today, and you can cancel anytime before the trial ends. Payments are handled securely by Stripe.
          </p>
        </form>

        <p className="mt-5 text-center text-sm">
          Already a member?{" "}
          <Link href="/login" className="font-extrabold text-purple underline">Log in</Link>
        </p>
      </div>
    </Shell>
  );
}
