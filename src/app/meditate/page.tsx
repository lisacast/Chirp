"use client";

import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import PageHeader from "@/components/PageHeader";
import MeditationArt from "@/components/MeditationArt";
import { ART } from "@/data/art";
import { PauseIcon, PlayIcon } from "@/components/Icons";
import { MEDITATIONS, getMeditation, type Meditation } from "@/data/meditations";
import { markListened } from "@/lib/profile";
import { track } from "@/lib/track";

const KINDS = ["All", "Calm", "Focus", "Hard moments", "Kindness", "Sleep"] as const;

export default function MeditatePage() {
  const [kind, setKind] = useState<(typeof KINDS)[number]>("All");
  const [current, setCurrent] = useState<Meditation | null>(null);

  useEffect(() => {
    const id = new URLSearchParams(location.search).get("play");
    const m = id ? getMeditation(id) : undefined;
    if (m) setCurrent(m);
  }, []);

  const list = MEDITATIONS.filter((m) => kind === "All" || m.kind === kind);

  return (
    <Shell width="wide">
      <PageHeader art={ART.meditate} kicker="Guided on screen, at your own pace" title="Meditate" />


      {current && <Player key={current.id} m={current} onClose={() => setCurrent(null)} />}

      <div className="no-bar -mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:px-0" role="tablist" aria-label="Filter">
        {KINDS.map((k) => (
          <button
            key={k}
            role="tab"
            aria-selected={kind === k}
            onClick={() => setKind(k)}
            className={`chip h-10 shrink-0 border px-4 text-sm ${kind === k ? "border-purple bg-p-lilac text-purple" : "border-hair bg-white"}`}
          >
            {k}
          </button>
        ))}
      </div>

      <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {list.map((m) => (
          <li key={m.id}>
            <button
              onClick={() => {
                setCurrent(m);
                window.scrollTo({ top: 0 });
              }}
              className="card flex h-full w-full flex-col overflow-hidden p-2 text-left hover:border-purple"
            >
              <MeditationArt id={m.id} scrim={false} className="aspect-[16/9] w-full rounded-[14px]" />
              <span className="flex items-center gap-3 p-3">
                <span className="min-w-0 flex-1">
                  <span className="text-xs font-extrabold text-[#5B3FD9]">
                    {m.kind} · {m.minutes} min
                  </span>
                  <span className="block font-display text-xl font-extrabold leading-tight">{m.title}</span>
                </span>
                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-yellow">
                  <PlayIcon className="ml-0.5 h-5 w-5" />
                </span>
              </span>
            </button>
          </li>
        ))}
      </ul>
    </Shell>
  );
}

function Player({ m, onClose }: { m: Meditation; onClose: () => void }) {
  const [step, setStep] = useState(-1);
  const [auto, setAuto] = useState(true);
  const [done, setDone] = useState(false);
  const total = m.steps.length;

  // Auto-advance: time to read the line, plus the quiet pause after it.
  useEffect(() => {
    if (!auto || step < 0 || done) return;
    const [text, pause] = m.steps[step];
    const ms = (Math.max(3, text.split(" ").length / 2.5) + pause) * 1000;
    const t = setTimeout(() => go(step + 1), ms);
    return () => clearTimeout(t);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [step, auto, done]);

  function go(i: number) {
    if (i === 0 && step < 0) {
      track("listen_start_all");
      track("listen_start", m.id);
    }
    if (i >= total) {
      setDone(true);
      markListened(m.id, m.skillId);
      track("listen_done_all");
      track("listen_done", m.id);
      return;
    }
    setStep(Math.max(0, i));
  }

  const pct = done ? 100 : step < 0 ? 0 : Math.round((step / total) * 100);

  return (
    <section aria-label={m.title} className="relative mb-8 overflow-hidden rounded-[26px] bg-[#1E1650] text-white">
      <MeditationArt id={m.id} scrim={false} className="absolute inset-0 h-full w-full opacity-35" />
      <div className="relative p-6 sm:p-8">
        <div className="flex items-start justify-between gap-4">
          <div>
            <p className="text-sm font-extrabold text-sun">
              {m.kind} · about {m.minutes} min
            </p>
            <h2 className="mt-1 text-2xl font-bold sm:text-3xl">{m.title}</h2>
          </div>
          <button onClick={onClose} className="chip h-9 border border-white/40 px-4 text-sm hover:bg-white/10">
            Close
          </button>
        </div>

        <p aria-live="polite" className="mt-6 min-h-[6rem] text-xl leading-relaxed text-white sm:text-2xl">
          {done ? "Well done. Take a moment before you move on." : step >= 0 ? m.steps[step][0] : m.blurb}
        </p>

        <div className="mt-6 h-2 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100}>
          <div className="h-full bg-sun" style={{ width: `${pct}%` }} />
        </div>

        <div className="mt-6 flex flex-wrap items-center gap-3">
          {step < 0 || done ? (
            <button onClick={() => { setDone(false); setStep(-1); go(0); }} className="btn btn-primary !w-auto px-6">
              <PlayIcon className="h-5 w-5" /> {done ? "Start again" : "Begin"}
            </button>
          ) : (
            <>
              <button onClick={() => go(step - 1)} disabled={step === 0} className="rounded-full border border-white/40 px-5 py-2.5 font-bold disabled:opacity-40">
                ← Back
              </button>
              <button onClick={() => go(step + 1)} className="rounded-full bg-sun px-6 py-2.5 font-extrabold text-ink">
                Next →
              </button>
              <button onClick={() => setAuto((a) => !a)} className="ml-auto flex items-center gap-1.5 text-sm font-bold">
                {auto ? <PauseIcon className="h-4 w-4" /> : <PlayIcon className="h-4 w-4" />}
                {auto ? "Pause" : "Resume"}
              </button>
            </>
          )}
        </div>
        <p className="mt-4 text-sm text-white/80">
          {done ? "✓ Saved to your progress." : "Read each line slowly, then rest in the quiet. The next line appears on its own, or tap Next."}
        </p>
      </div>
    </section>
  );
}
