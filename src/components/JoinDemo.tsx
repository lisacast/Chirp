"use client";

import { useEffect, useRef, useState } from "react";
import Mascot from "./Mascot";
import { TrialText } from "./Offer";

// "Joining takes a minute": three steps that light up in turn, with small
// drawings (not the real screens).
const STEPS = [
  { title: "Pick a plan", text: "Monthly or yearly. Both start with 14 days free." },
  { title: "Make your account", text: "Just an email and a password." },
  { title: "Start your trial", text: "Secure checkout. Cancel anytime." },
];

export default function JoinDemo() {
  const [step, setStep] = useState(0);
  const [typed, setTyped] = useState(0);
  const ref = useRef<HTMLDivElement>(null);
  const email = "you@email.com";

  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      setStep(3);
      setTyped(email.length);
      return;
    }
    let alive = true;
    const timers: ReturnType<typeof setTimeout>[] = [];
    const wait = (ms: number) => new Promise<void>((r) => timers.push(setTimeout(r, ms)));
    (async () => {
      await new Promise<void>((resolve) => {
        const io = new IntersectionObserver((es) => {
          if (es.some((e) => e.isIntersecting)) {
            io.disconnect();
            resolve();
          }
        }, { threshold: 0.4 });
        if (ref.current) io.observe(ref.current);
        else resolve();
      });
      while (alive) {
        setStep(0);
        setTyped(0);
        await wait(1800);
        setStep(1);
        for (let i = 1; i <= email.length && alive; i++) {
          await wait(90);
          setTyped(i);
        }
        await wait(1200);
        setStep(2);
        await wait(1600);
        setStep(3);
        await wait(3200);
      }
    })();
    return () => {
      alive = false;
      timers.forEach(clearTimeout);
    };
  }, []);

  return (
    <div ref={ref} className="grid gap-3 md:grid-cols-3">
      {STEPS.map((s, i) => {
        const on = step === i;
        const done = step > i;
        return (
          <div key={s.title} className={`flex flex-col rounded-[24px] border-2 bg-white p-5 transition-colors duration-300 ${on ? "border-purple" : done ? "border-green" : "border-hair"}`}>
            <span className="flex items-center gap-2">
              <span className={`flex h-8 w-8 items-center justify-center rounded-full text-sm font-extrabold transition-colors duration-300 ${done ? "bg-green text-white" : on ? "bg-purple text-white" : "bg-page text-soft"}`}>
                {done ? "✓" : i + 1}
              </span>
              <span className="font-display text-lg font-extrabold">{s.title}</span>
            </span>
            <p className="mt-1 text-sm text-soft"><TrialText>{s.text}</TrialText></p>
            <div className="mt-4 flex h-24 items-center justify-center rounded-[18px] bg-page px-4" aria-hidden>
              {i === 0 && (
                <div className="flex w-full gap-2">
                  {["$4.99/mo", "$49.99/yr"].map((t, k) => (
                    <span key={t} className={`flex-1 rounded-[12px] border-2 px-2 py-3 text-center text-sm font-extrabold transition-colors duration-300 ${(on || done) && k === 0 ? "border-purple bg-p-lilac text-purple" : "border-hair bg-white"}`}>
                      {t}
                    </span>
                  ))}
                </div>
              )}
              {i === 1 && (
                <div className="w-full space-y-1.5">
                  <span className="block rounded-[10px] border border-hair bg-white px-3 py-1.5 text-sm">
                    {email.slice(0, typed)}
                    {on && <span className="demo-caret">|</span>}
                    {!typed && !on && <span className="text-soft">Email</span>}
                  </span>
                  <span className="block rounded-[10px] border border-hair bg-white px-3 py-1.5 text-sm tracking-widest">{typed === email.length || done ? "••••••••" : <span className="tracking-normal text-soft">Password</span>}</span>
                </div>
              )}
              {i === 2 && (
                <span className={`flex items-center gap-2 rounded-full px-4 py-2 font-extrabold transition-colors duration-300 ${done ? "bg-p-mint text-green-ink" : on ? "bg-yellow" : "bg-white"}`}>
                  {done ? (
                    <>
                      <Mascot size={30} /> You&apos;re in!
                    </>
                  ) : (
                    "Start free trial"
                  )}
                </span>
              )}
            </div>
          </div>
        );
      })}
    </div>
  );
}
