"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { forgetAccount } from "@/lib/account";
import { giftPost } from "@/lib/gift";
import { updateProfile } from "@/lib/profile";
import { track } from "@/lib/track";

interface Found {
  code: string;
  kind: "gift" | "group";
  from: string;
  name: string;
  message: string;
  canShare?: boolean;
}

export default function Redeem() {
  const [code, setCode] = useState("");
  const [found, setFound] = useState<Found | null>(null);
  const [email, setEmail] = useState("");
  const [pass, setPass] = useState("");
  const [nickname, setNickname] = useState("");
  const [age, setAge] = useState(false);
  const [terms, setTerms] = useState(false);
  const [share, setShare] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function check(c: string) {
    if (c.replace(/[^a-z0-9]/gi, "").length < 8) return;
    setBusy(true);
    setError("");
    const r = await giftPost<Found & { ok?: boolean }>("check", { code: c });
    setBusy(false);
    if (r.ok) {
      setFound(r);
      if (r.name) setNickname(r.name);
      track(`redeem_view_${r.kind}`);
    } else setError(r.error || "That code doesn't look right. Please check it and try again.");
  }

  useEffect(() => {
    const c = new URLSearchParams(location.search).get("code") || "";
    if (c) {
      setCode(c);
      check(c);
    }
  }, []);

  const ready = !!found && /\S+@\S+\.\S+/.test(email) && pass.length >= 8 && age && terms && !busy;

  async function redeem(e: React.FormEvent) {
    e.preventDefault();
    if (!ready || !found) return;
    setBusy(true);
    setError("");
    if (nickname.trim()) updateProfile({ nickname: nickname.trim().slice(0, 30) });
    const r = await giftPost<{ ok?: boolean; next?: string }>("redeem", { code: found.code, email, password: pass, age13: age, terms, share: found.kind === "group" && found.canShare !== false && share });
    forgetAccount();
    if (r.ok && r.next) {
      track(`redeem_done_${found.kind}`);
      location.href = r.next;
    } else {
      setError(r.error || "Something went wrong. Please try again.");
      setBusy(false);
    }
  }

  return (
    <Shell gated={false} hideNav>
      <div className="mx-auto w-full max-w-lg">
        <div className="text-center">
          <div className="relative mx-auto w-fit">
            <Mascot size={84} />
            <span className="absolute -bottom-1 -right-3 text-4xl" aria-hidden>
              {found?.kind === "group" ? "🎟️" : "🎁"}
            </span>
          </div>
          <h1 className="mt-2 text-[2rem] leading-tight">
            {found ? (found.kind === "gift" ? `${found.name ? `${found.name}, ` : ""}${found.from} gave you Chirp` : `Chirp, provided by ${found.from}`) : "Open your Chirp code"}
          </h1>
          <p className="mt-1 text-soft">
            {found ? "It's already paid for, so there's nothing to pay or download. Make your account and you're in." : "Enter the code from your gift card, email or program. It looks like CHIRP-AB12-CD34."}
          </p>
        </div>

        {found?.message && (
          <blockquote className="mt-4 rounded-[20px] bg-p-yellow px-5 py-4">
            <p className="text-lg">&ldquo;{found.message}&rdquo;</p>
            <p className="mt-1 text-sm font-bold">— {found.from}</p>
          </blockquote>
        )}

        {!found ? (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              check(code);
            }}
            className="card mt-5 flex flex-col gap-3 p-5 sm:p-7"
          >
            <label className="block">
              <span className="text-sm font-bold">Your code</span>
              <input
                value={code}
                onChange={(e) => setCode(e.target.value.toUpperCase())}
                placeholder="CHIRP-XXXX-XXXX"
                autoCapitalize="characters"
                autoComplete="off"
                spellCheck={false}
                className="field mt-1 font-mono tracking-wider"
                required
              />
            </label>
            {error && <p role="alert" className="rounded-[14px] bg-p-blush px-4 py-3 text-sm font-bold text-coral-ink">{error}</p>}
            <button type="submit" disabled={busy || code.replace(/[^a-z0-9]/gi, "").length < 8} className="btn btn-primary">
              {busy ? "Checking…" : "Open it"}
            </button>
          </form>
        ) : (
          <form onSubmit={redeem} className="card mt-5 flex flex-col gap-4 p-5 sm:p-7">
            <div>
              <p className="label">Make your account</p>
              <label className="block">
                <span className="text-sm font-bold">Your email</span>
                <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="field mt-1" required />
                <span className="mt-1 block text-xs text-soft">Only for logging in and the occasional note about Chirp itself.</span>
              </label>
              <label className="mt-3 block">
                <span className="text-sm font-bold">Password</span>
                <input type="password" autoComplete="new-password" minLength={8} value={pass} onChange={(e) => setPass(e.target.value)} className="field mt-1" required />
                <span className="mt-1 block text-xs text-soft">At least 8 characters. Already a member? Use your usual email and password.</span>
              </label>
              <label className="mt-3 block">
                <span className="text-sm font-bold">What should Chirp call you? (optional)</span>
                <input value={nickname} onChange={(e) => setNickname(e.target.value)} maxLength={30} placeholder="A nickname is perfect" className="field mt-1" />
              </label>
            </div>
            <div className="space-y-3">
              <label className="flex items-start gap-3">
                <input type="checkbox" checked={age} onChange={(e) => setAge(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
                <span className="font-bold">I am 13 or older</span>
              </label>
              <label className="flex items-start gap-3">
                <input type="checkbox" checked={terms} onChange={(e) => setTerms(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
                <span>
                  I agree to the{" "}
                  <Link href="/terms" className="font-bold text-purple underline">Terms of Use</Link> and{" "}
                  <Link href="/privacy" className="font-bold text-purple underline">Privacy Policy</Link>. I understand Chirp is not a medical app, therapy or an emergency service.
                </span>
              </label>
              {found.kind === "group" && found.canShare !== false && (
                <label className="flex items-start gap-3">
                  <input type="checkbox" checked={share} onChange={(e) => setShare(e.target.checked)} className="mt-1 h-5 w-5 shrink-0 accent-purple" />
                  <span>
                    Share my minutes in Chirp and the skills I complete with {found.from}. Never my chats. I can stop anytime in Settings.
                  </span>
                </label>
              )}
            </div>
            {error && <p role="alert" className="rounded-[14px] bg-p-blush px-4 py-3 text-sm font-bold text-coral-ink">{error}</p>}
            <button type="submit" disabled={!ready} className="btn btn-primary">
              {busy ? "One moment…" : "Start using Chirp"}
            </button>
            <p className="text-center text-xs text-soft">
              {found.kind === "group" && found.canShare !== false && share
                ? `${found.from} will see your minutes and completed skills, never your chats, moods or notes. Chats start fresh every time and are never saved.`
                : `${found.from} won't see your chats, moods or progress. Chats start fresh every time and are never saved.`}
            </p>
          </form>
        )}

        <p className="mt-5 text-center text-sm">
          Already opened your code?{" "}
          <Link href="/login" className="font-extrabold text-purple underline">Log in</Link>
        </p>
      </div>
    </Shell>
  );
}
