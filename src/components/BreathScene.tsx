"use client";

/* eslint-disable @next/next/no-img-element */
import { useEffect, useRef, useState } from "react";
import { BREATH_SCENES, hash, photoSrc } from "@/data/art";

// Breathing pacer drawn over one of the owner's nature photos.
// Three ways to follow the breath:
//   wave  – a ball rides a line: up to breathe in, flat to hold, down to breathe out
//   dial  – a clock hand sweeps through coloured slices for each part of the breath
//   shape – a ball travels round a triangle or square, one side per part of the breath
export type BreathStyle = "wave" | "dial" | "shape";

type Phase = [string, number];
type Dir = "in" | "out" | "hold";

const fmt = (s: number) => `${Math.floor(s / 60)}:${String(Math.max(0, s) % 60).padStart(2, "0")}`;

function dirOf(label: string): Dir {
  const l = label.toLowerCase();
  if (l.startsWith("hold") || l.includes("pause")) return "hold";
  if (/out|sigh|let go|rolls out|release|exhale/.test(l)) return "out";
  return "in";
}

const ease = (x: number) => 0.5 - Math.cos(Math.PI * x) / 2;

export default function BreathScene({
  phases,
  mins: startMins = 1,
  style: startStyle = "wave",
  seed = "",
  onStart,
  onDone,
}: {
  phases: Phase[];
  mins?: number;
  style?: BreathStyle;
  seed?: string;
  onStart?: () => void;
  onDone?: () => void;
}) {
  const pattern = phases.map(([l]) => dirOf(l)).join(",");
  const canShape = pattern === "in,hold,out" || pattern === "in,hold,out,hold";
  const [style, setStyle] = useState<BreathStyle>(startStyle === "shape" && !canShape ? "dial" : startStyle);
  const [scene, setScene] = useState(() => hash(seed || phases.map((p) => p[0]).join()) % BREATH_SCENES.length);
  const [mins, setMins] = useState(startMins);
  const [on, setOn] = useState(false);
  const [t, setT] = useState(0); // seconds since start
  const [finished, setFinished] = useState(false);
  const raf = useRef<number | null>(null);
  const t0 = useRef(0);

  const dirs = phases.map(([l]) => dirOf(l));
  const total = phases.reduce((a, p) => a + p[1], 0);

  useEffect(() => () => {
    if (raf.current) cancelAnimationFrame(raf.current);
  }, []);

  function start() {
    onStart?.();
    setFinished(false);
    setOn(true);
    t0.current = performance.now();
    const loop = () => {
      const e = (performance.now() - t0.current) / 1000;
      if (e >= mins * 60) {
        setOn(false);
        setT(0);
        setFinished(true);
        onDone?.();
        return;
      }
      setT(e);
      raf.current = requestAnimationFrame(loop);
    };
    raf.current = requestAnimationFrame(loop);
  }
  function stop() {
    if (raf.current) cancelAnimationFrame(raf.current);
    setOn(false);
    setT(0);
  }

  // Where are we in the cycle?
  const ct = on ? t % total : 0;
  let idx = 0;
  let acc = 0;
  while (idx < phases.length - 1 && ct >= acc + phases[idx][1]) acc += phases[idx++][1];
  const frac = on ? (ct - acc) / phases[idx][1] : 0;
  const secsLeftInPhase = Math.ceil(phases[idx][1] - (ct - acc));
  const left = Math.max(0, Math.ceil(mins * 60 - t));

  const dir = dirs[idx];
  const label = !on ? (finished ? "Nice work" : "Ready when you are") : phases[idx][0];
  const hint = !on ? (finished ? "Notice how you feel now." : style === "wave" ? "Breathe in as the ball goes up, out as it goes down." : style === "dial" ? "Follow the hand around the circle." : "Follow the ball around the shape.") : dir === "hold" ? "Hold gently" : style === "wave" ? (dir === "in" ? "as the ball goes up" : "as the ball goes down") : "";

  const photo = BREATH_SCENES[scene];

  return (
    <div className="overflow-hidden rounded-[26px] bg-[#14121F] text-white">
      <div className="relative h-[clamp(26rem,64vh,38rem)] w-full">
        <img src={photoSrc(photo)} alt="" className="absolute inset-0 h-full w-full object-cover" />
        <div className="absolute inset-0" style={{ background: "linear-gradient(to bottom, rgba(20,18,31,0.62) 0%, rgba(20,18,31,0.18) 38%, rgba(20,18,31,0.18) 70%, rgba(20,18,31,0.6) 100%)" }} />

        {/* Words */}
        <div className="absolute inset-x-0 top-0 px-5 pt-6 text-center" aria-live="polite">
          <p className="font-display text-[2rem] font-extrabold leading-tight sm:text-[2.4rem]" style={{ textShadow: "0 2px 12px rgba(0,0,0,0.45)" }}>
            {label}
          </p>
          <p className="mt-1 min-h-6 font-bold text-white/90" style={{ textShadow: "0 1px 8px rgba(0,0,0,0.5)" }}>
            {on ? [dir === "hold" ? "Hold gently" : hint, secsLeftInPhase].filter(Boolean).join(" · ") : hint}
          </p>
        </div>

        {/* Pacer */}
        <div className="absolute inset-x-0 bottom-20 top-28">
          {style === "wave" && <Wave phases={phases} dirs={dirs} t={on ? t : 0} total={total} />}
          {style === "dial" && <Dial phases={phases} idx={idx} pos={on ? (acc + frac * phases[idx][1]) / total : 0} on={on} />}
          {style === "shape" && canShape && <Shape phases={phases} dirs={dirs} idx={idx} frac={frac} on={on} />}
        </div>

        {/* Controls */}
        <div className="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-center gap-2 px-4 pb-4">
          {on ? (
            <>
              <span className="chip h-10 bg-black/35 px-4 text-sm backdrop-blur-sm">{fmt(left)} left</span>
              <button onClick={stop} className="h-11 rounded-full border border-white/60 bg-black/25 px-6 font-extrabold backdrop-blur-sm">
                Stop
              </button>
            </>
          ) : (
            <button onClick={start} className="h-12 rounded-full bg-yellow px-8 font-extrabold text-ink shadow-[0_6px_20px_rgba(0,0,0,0.25)]">
              {finished ? "Go again" : "Start breathing"}
            </button>
          )}
        </div>
      </div>

      {/* Settings strip */}
      {!on && (
        <div className="flex flex-wrap items-center gap-x-4 gap-y-2 bg-white px-4 py-3 text-sm text-ink">
          <span className="flex items-center gap-1.5" role="group" aria-label="Length">
            <span className="font-bold text-soft">Length</span>
            {[1, 3, 5].map((m) => (
              <button key={m} onClick={() => setMins(m)} aria-pressed={mins === m} className={`chip h-8 border px-3 ${mins === m ? "border-purple bg-p-lilac text-purple" : "border-hair"}`}>
                {m} min
              </button>
            ))}
          </span>
          <span className="flex items-center gap-1.5" role="group" aria-label="Style">
            <span className="font-bold text-soft">Style</span>
            {(["wave", "dial", ...(canShape ? ["shape"] : [])] as BreathStyle[]).map((s) => (
              <button key={s} onClick={() => setStyle(s)} aria-pressed={style === s} className={`chip h-8 border px-3 capitalize ${style === s ? "border-purple bg-p-lilac text-purple" : "border-hair"}`}>
                {s === "shape" ? (phases.length === 3 ? "Triangle" : "Square") : s === "dial" ? "Dial" : "Wave"}
              </button>
            ))}
          </span>
          <button onClick={() => setScene((x) => (x + 1) % BREATH_SCENES.length)} className="chip ml-auto h-8 border border-hair px-3">
            🏞️ New scene
          </button>
          <p className="w-full text-xs text-soft">{phases.map(([a, b]) => `${a} ${b}s`).join(" · ")}</p>
        </div>
      )}
    </div>
  );
}

/* ── Wave: the line scrolls left, the ball stays in the middle ── */
const LOW = 78;
const HIGH = 22;

function levelAt(time: number, phases: Phase[], dirs: Dir[], total: number) {
  const ct = ((time % total) + total) % total;
  let acc = 0;
  let lvl = LOW;
  // Targets: a run of in-breaths (sniff in, top up) shares the climb; out-breaths share the fall.
  const targets: number[] = [];
  for (let i = 0; i < dirs.length; i++) {
    const d = dirs[i];
    if (d === "hold") {
      targets.push(i ? targets[i - 1] : LOW);
      continue;
    }
    let start = i;
    while (start > 0 && dirs[start - 1] === d) start--;
    let end = i;
    while (end < dirs.length - 1 && dirs[end + 1] === d) end++;
    const share = (i - start + 1) / (end - start + 1);
    const base = d === "in" ? LOW : HIGH;
    const goal = d === "in" ? HIGH : LOW;
    targets.push(base + (goal - base) * share);
  }
  for (let i = 0; i < phases.length; i++) {
    const d = phases[i][1];
    const from = lvl;
    const to = targets[i];
    if (ct < acc + d) return from + (to - from) * ease((ct - acc) / d);
    lvl = to;
    acc += d;
  }
  return lvl;
}

function Wave({ phases, dirs, t, total }: { phases: Phase[]; dirs: Dir[]; t: number; total: number }) {
  const win = Math.max(total * 1.4, 12); // seconds visible across the width
  const pts: string[] = [];
  for (let i = 0; i <= 120; i++) {
    const x = (i / 120) * 100;
    const time = t - win / 2 + (i / 120) * win;
    pts.push(`${x.toFixed(2)},${levelAt(time, phases, dirs, total).toFixed(2)}`);
  }
  const ballY = levelAt(t, phases, dirs, total);
  return (
    <div className="relative h-full w-full">
      <svg viewBox="0 0 100 100" preserveAspectRatio="none" className="absolute inset-0 h-full w-full" aria-hidden>
        <polyline points={pts.join(" ")} fill="none" stroke="rgba(255,255,255,0.85)" strokeWidth="6" strokeLinecap="round" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
      </svg>
      <span
        className="absolute h-14 w-14 -translate-x-1/2 -translate-y-1/2 rounded-full border-4 border-white bg-yellow shadow-[0_4px_16px_rgba(0,0,0,0.35)]"
        style={{ left: "50%", top: `${ballY}%` }}
        aria-hidden
      />
    </div>
  );
}

/* ── Dial: one sweep of the hand per breath ── */
function Dial({ phases, idx, pos, on }: { phases: Phase[]; idx: number; pos: number; on: boolean }) {
  const total = phases.reduce((a, p) => a + p[1], 0);
  const c = 150;
  const r = 118;
  const pt = (frac: number, rad: number) => {
    const a = frac * 2 * Math.PI - Math.PI / 2;
    return [c + rad * Math.cos(a), c + rad * Math.sin(a)];
  };
  let acc = 0;
  const slices = phases.map(([label, d], i) => {
    const a0 = acc / total;
    const a1 = (acc + d) / total;
    acc += d;
    const [x0, y0] = pt(a0, r);
    const [x1, y1] = pt(a1, r);
    const large = a1 - a0 > 0.5 ? 1 : 0;
    const [lx, ly] = pt((a0 + a1) / 2, r * 0.58);
    return { i, label, path: `M${c},${c} L${x0},${y0} A${r},${r} 0 ${large} 1 ${x1},${y1} Z`, lx, ly };
  });
  const [hx, hy] = pt(pos, r - 12);
  return (
    <svg viewBox="0 0 300 300" className="mx-auto h-full max-h-full w-auto max-w-full" aria-hidden>
      <circle cx={c} cy={c} r={r + 6} fill="rgba(20,18,31,0.28)" stroke="rgba(255,255,255,0.9)" strokeWidth="3" />
      {slices.map((s) => (
        <g key={s.i}>
          <path d={s.path} fill={on && s.i === idx ? "rgba(255,255,255,0.42)" : s.i % 2 ? "rgba(255,255,255,0.1)" : "rgba(255,255,255,0.2)"} stroke="rgba(255,255,255,0.7)" strokeWidth="1.5" />
          <text x={s.lx} y={s.ly} fill="#fff" fontSize="13" fontWeight="800" textAnchor="middle" dominantBaseline="middle" style={{ fontFamily: "var(--font-sans)" }}>
            {shortLabel(s.label)}
          </text>
        </g>
      ))}
      {Array.from({ length: 60 }, (_, i) => {
        const [a, b] = pt(i / 60, r + 6);
        const [x2, y2] = pt(i / 60, r + (i % 5 ? 0 : -6));
        return <line key={i} x1={a} y1={b} x2={x2} y2={y2} stroke="rgba(255,255,255,0.7)" strokeWidth={i % 5 ? 1 : 2.5} />;
      })}
      <line x1={c} y1={c} x2={hx} y2={hy} stroke="#fff" strokeWidth="5" strokeLinecap="round" />
      <circle cx={hx} cy={hy} r="12" fill="#FFCD05" stroke="#fff" strokeWidth="3" />
      <circle cx={c} cy={c} r="7" fill="#fff" />
    </svg>
  );
}

function shortLabel(l: string) {
  const d = dirOf(l);
  if (d === "hold") return "Hold";
  if (l.length <= 12) return l;
  return d === "in" ? "Breathe in" : "Breathe out";
}

/* ── Shape: one side per part of the breath ── */
function Shape({ phases, dirs, idx, frac, on }: { phases: Phase[]; dirs: Dir[]; idx: number; frac: number; on: boolean }) {
  // Triangle (in, hold, out): up the left side, across the flat top, down to the point.
  // Square (in, hold, out, hold): up, across, down, back along the bottom.
  const tri = phases.length === 3;
  const pts: [number, number][] = tri
    ? dirs[1] === "hold"
      ? [[150, 260], [40, 60], [260, 60]]
      : [[40, 240], [150, 50], [260, 240]]
    : [[50, 250], [50, 50], [250, 50], [250, 250]];
  const n = pts.length;
  const a = pts[idx];
  const b = pts[(idx + 1) % n];
  const k = on ? ease(frac) : 0;
  const bx = a[0] + (b[0] - a[0]) * k;
  const by = a[1] + (b[1] - a[1]) * k;
  return (
    <svg viewBox="0 0 300 300" className="mx-auto h-full max-h-full w-auto max-w-full" aria-hidden>
      <polygon points={pts.map((p) => p.join(",")).join(" ")} fill="rgba(20,18,31,0.22)" stroke="rgba(255,255,255,0.55)" strokeWidth="5" strokeLinejoin="round" />
      {on && <line x1={a[0]} y1={a[1]} x2={b[0]} y2={b[1]} stroke="#fff" strokeWidth="7" strokeLinecap="round" />}
      {phases.map(([label], i) => {
        const p = pts[i];
        const q = pts[(i + 1) % n];
        const mx = (p[0] + q[0]) / 2;
        const my = (p[1] + q[1]) / 2;
        const cx = 150;
        const cy = tri ? (dirs[1] === "hold" ? 127 : 177) : 150;
        // Sit the label just inside the side, turned to run along it.
        const len = Math.hypot(mx - cx, my - cy) || 1;
        const lx = mx + ((cx - mx) / len) * 22;
        const ly = my + ((cy - my) / len) * 22;
        let ang = (Math.atan2(q[1] - p[1], q[0] - p[0]) * 180) / Math.PI;
        if (ang > 90) ang -= 180;
        if (ang < -90) ang += 180;
        return (
          <text key={i} x={lx} y={ly} transform={`rotate(${ang.toFixed(1)} ${lx.toFixed(1)} ${ly.toFixed(1)})`} fill="#fff" fontSize="14" fontWeight="800" textAnchor="middle" dominantBaseline="middle" opacity={on && i !== idx ? 0.65 : 1} style={{ fontFamily: "var(--font-sans)" }}>
            {shortLabel(label)}
          </text>
        );
      })}
      <circle cx={bx} cy={by} r="16" fill="#FFCD05" stroke="#fff" strokeWidth="4" />
    </svg>
  );
}
