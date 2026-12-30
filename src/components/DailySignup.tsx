"use client";

import { useEffect, useId, useState } from "react";

const DONE = "chirp.daily.v1";

/**
 * Sign-up for the free daily inspiration email. Sits in the page, never a popup.
 * Hidden on later visits once this browser has signed up. Works without JavaScript
 * too: the form then posts to the /daily/ page. Server side: public/api/daily-lib.php.
 */
export default function DailySignup({ source, className = "" }: { source: string; className?: string }) {
  const id = useId();
  const [hide, setHide] = useState(false);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState("");
  const [error, setError] = useState("");

  useEffect(() => {
    try {
      setHide(localStorage.getItem(DONE) === "1");
    } catch {}
  }, []);

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    setBusy(true);
    setError("");
    try {
      const r = await fetch("/daily/", { method: "POST", headers: { Accept: "application/json" }, body: new FormData(form) });
      const d = (await r.json()) as { ok: boolean; message: string };
      if (d.ok) {
        setDone(d.message);
        try {
          localStorage.setItem(DONE, "1");
        } catch {}
      } else setError(d.message);
    } catch {
      setError("That didn't go through. Please check your connection and try again.");
    }
    setBusy(false);
  }

  if (hide) return null;
  return (
    <section aria-labelledby={`${id}-h`} className={`print:hidden rounded-[26px] bg-p-mint p-5 sm:p-7 ${className}`}>
      <div className="grid items-center gap-4 md:grid-cols-2 md:gap-8">
        <div>
          <h2 id={`${id}-h`} className="text-[1.6rem] leading-[1.15]">
            A little inspiration, every morning
          </h2>
          <p className="mt-2 leading-[1.4]">One short, free email a day with a kind thought and a small thing to practice. You don&apos;t need an account.</p>
        </div>
        <div>
        <div role="status">{done && <p className="rounded-2xl bg-white p-4 font-bold leading-[1.4]">{done}</p>}</div>
        {!done && (
          <form action="/daily/" method="post" onSubmit={submit}>
            <label htmlFor={`${id}-e`} className="mb-1 block font-bold">
              Email address
            </label>
              <input
                id={`${id}-e`}
                name="email"
                type="email"
                required
                maxLength={190}
                autoComplete="email"
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id}-x` : undefined}
                className="h-12 w-full min-w-0 rounded-xl border-2 border-ink bg-white px-3 text-base"
              />
            <label className="mt-3 flex items-start gap-2.5 text-sm leading-[1.35]">
              <input type="checkbox" name="age" value="1" required className="h-6 w-6 shrink-0 accent-ink" />
              <span className="pt-0.5">I&apos;m 13 or older, and I&apos;d like Chirp&apos;s daily email.</span>
            </label>
            <input type="hidden" name="source" value={source} />
            <div aria-hidden="true" className="absolute -left-[9999px] h-px w-px overflow-hidden">
              <input type="text" name="website" tabIndex={-1} autoComplete="off" aria-label="Website" />
            </div>
            {error && (
              <p id={`${id}-x`} role="alert" className="mt-2 font-bold text-coral-ink">
                {error}
              </p>
            )}
              <button disabled={busy} className="btn btn-primary mt-3 sm:!w-auto sm:px-8">
                {busy ? "Sending…" : "Sign up"}
              </button>
            <p className="mt-2 text-sm leading-[1.35]">
              Stop any time with one tap. See our{" "}
              <a href="/privacy/" className="font-bold underline">
                Privacy Policy
              </a>
              .
            </p>
          </form>
        )}
        </div>
      </div>
    </section>
  );
}
