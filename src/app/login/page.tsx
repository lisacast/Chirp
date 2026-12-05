"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { accountPost, forgetAccount } from "@/lib/account";

type Mode = "login" | "forgot" | "sent" | "reset" | "renew";

export default function Login() {
  const [mode, setMode] = useState<Mode>("login");
  const [email, setEmail] = useState("");
  const [pass, setPass] = useState("");
  const [token, setToken] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [note, setNote] = useState("");
  const [payUrl, setPayUrl] = useState("");

  useEffect(() => {
    const q = new URLSearchParams(location.search);
    const t = q.get("reset");
    if (t) {
      setToken(t);
      setMode("reset");
    }
    if (q.get("renew")) setNote("Your membership isn't active right now. Log in to restart it.");
    if (q.get("error") === "checkout") setError("We couldn't confirm your checkout. If you were charged, log in below or email support@playchirp.com.");
  }, []);

  async function login(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError("");
    const r = await accountPost<{ ok?: boolean; needsPayment?: boolean; url?: string; status?: string }>("login", { email, password: pass });
    forgetAccount();
    setBusy(false);
    if (r.ok) location.href = "/lobby/";
    else if (r.needsPayment && r.url) {
      setPayUrl(r.url);
      setMode("renew");
    } else setError(r.error || "Something went wrong on our side. Please try again, or email support@playchirp.com and we’ll sort it out.");
  }

  async function forgot(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    await accountPost("forgot", { email });
    setBusy(false);
    setMode("sent");
  }

  async function reset(e: React.FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError("");
    const r = await accountPost<{ ok?: boolean }>("reset", { token, password: pass });
    setBusy(false);
    if (r.ok) {
      history.replaceState(null, "", "/login/");
      setPass("");
      setNote("Your password is updated. Please log in.");
      setMode("login");
    } else setError(r.error || "Something went wrong on our side. Please try again, or email support@playchirp.com and we’ll sort it out.");
  }

  const title = { login: "Welcome back", forgot: "Reset your password", sent: "Check your email", reset: "Choose a new password", renew: "Restart your membership" }[mode];

  return (
    <Shell gated={false} hideNav>
      <div className="mx-auto w-full max-w-md">
        <div className="text-center">
          <Mascot size={84} className="mx-auto" />
          <h1 className="mt-2 text-[2rem] leading-tight">{title}</h1>
        </div>

        <div className="card mt-5 p-5 sm:p-7">
          {note && <p className="mb-4 rounded-[14px] bg-p-mint px-4 py-3 text-sm font-bold text-green-ink">{note}</p>}
          {error && <p role="alert" className="mb-4 rounded-[14px] bg-p-blush px-4 py-3 text-sm font-bold text-coral-ink">{error}</p>}

          {mode === "login" && (
            <form onSubmit={login} className="flex flex-col gap-3">
              <label className="block">
                <span className="text-sm font-bold">Email</span>
                <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="field mt-1" required />
              </label>
              <label className="block">
                <span className="text-sm font-bold">Password</span>
                <input type="password" autoComplete="current-password" value={pass} onChange={(e) => setPass(e.target.value)} className="field mt-1" required />
              </label>
              <button type="submit" disabled={busy} className="btn btn-primary mt-2">{busy ? "One moment…" : "Log in"}</button>
              <button type="button" onClick={() => { setMode("forgot"); setError(""); setNote(""); }} className="text-sm font-bold text-purple underline">
                Forgot your password?
              </button>
            </form>
          )}

          {mode === "forgot" && (
            <form onSubmit={forgot} className="flex flex-col gap-3">
              <p className="text-soft">Enter your email and we&apos;ll send you a link to choose a new password.</p>
              <label className="block">
                <span className="text-sm font-bold">Email</span>
                <input type="email" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} className="field mt-1" required />
              </label>
              <button type="submit" disabled={busy} className="btn btn-primary mt-2">Send reset link</button>
              <button type="button" onClick={() => setMode("login")} className="text-sm font-bold text-purple underline">Back to log in</button>
            </form>
          )}

          {mode === "sent" && (
            <div className="text-center">
              <p>If that email has a Chirp account, a reset link is on its way. It works for one hour. Check your spam folder too.</p>
              <button onClick={() => setMode("login")} className="btn btn-secondary mt-4">Back to log in</button>
            </div>
          )}

          {mode === "reset" && (
            <form onSubmit={reset} className="flex flex-col gap-3">
              <label className="block">
                <span className="text-sm font-bold">New password</span>
                <input type="password" autoComplete="new-password" minLength={8} value={pass} onChange={(e) => setPass(e.target.value)} className="field mt-1" required />
                <span className="mt-1 block text-xs text-soft">At least 8 characters.</span>
              </label>
              <button type="submit" disabled={busy} className="btn btn-primary mt-2">Save new password</button>
            </form>
          )}

          {mode === "renew" && (
            <div className="text-center">
              <p>Your membership isn&apos;t active right now. Restart it with secure checkout and you&apos;ll be right back in.</p>
              <a href={payUrl} className="btn btn-primary mt-4">Continue to checkout</a>
            </div>
          )}
        </div>

        <p className="mt-5 text-center text-sm">
          New to Chirp?{" "}
          <Link href="/join" className="font-extrabold text-purple underline">Start your free trial</Link>
        </p>
      </div>
    </Shell>
  );
}
