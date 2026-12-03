"use client";

import { useEffect, useState } from "react";
import { shareCode, shareStatus, shareWithGroup, stopSharing, type Viewer } from "@/lib/share";

/** Settings card: share time spent and skills completed with a clinician or program. */
export default function ShareProgress({ group }: { group?: string }) {
  const [viewers, setViewers] = useState<Viewer[] | null>(null);
  const [code, setCode] = useState<{ code: string; expires: number } | null>(null);
  const [err, setErr] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    shareStatus().then((s) => {
      setViewers(s.viewers);
      if (s.error) setErr(s.error);
    });
  }, []);

  const make = async () => {
    setBusy(true);
    setErr("");
    const r = await shareCode();
    setBusy(false);
    if (r.code && r.expires) setCode({ code: r.code, expires: r.expires });
    else setErr(r.error || "We couldn't make a code. Please try again in a minute.");
  };

  const joinGroup = async () => {
    setBusy(true);
    setErr("");
    const r = await shareWithGroup();
    setBusy(false);
    if (r.viewers) setViewers(r.viewers);
    else setErr(r.error || "We couldn't start sharing. Please try again in a minute.");
  };
  const groupOffer = !!group && viewers !== null && !viewers.some((v) => v.kind === "group");

  const stop = async (v: Viewer) => {
    const who = v.org ? `${v.name} (${v.org})` : v.name;
    if (!window.confirm(`Stop sharing with ${who}? They won't see any more of your progress, and what they saw before is deleted for them.`)) return;
    const r = await stopSharing(v.id);
    if (r.error) setErr(r.error);
    else setViewers(r.viewers ?? []);
  };

  return (
    <div className="card mt-3 p-5">
      <p className="text-sm">
        Working with a therapist, DBT group or program? You can let them see how your practice is going, so your
        sessions can build on it.
      </p>
      <div className="mt-4 grid gap-3 sm:grid-cols-2">
        <div className="rounded-[14px] bg-p-mint p-3 text-sm">
          <p className="font-extrabold">What they can see</p>
          <p className="mt-1 text-soft">Minutes you spent in Chirp each day, and the skills you completed.</p>
        </div>
        <div className="rounded-[14px] bg-p-yellow p-3 text-sm">
          <p className="font-extrabold">What stays private</p>
          <p className="mt-1 text-soft">Your chats with Chirp, moods, diary cards, notes and anything you type.</p>
        </div>
      </div>

      {viewers && viewers.length > 0 && (
        <ul className="mt-4 divide-y divide-hair rounded-[14px] border border-hair">
          {viewers.map((v) => (
            <li key={v.id} className="flex flex-wrap items-center gap-3 p-3">
              <span className="min-w-0 flex-1">
                <span className="block font-extrabold">{v.name}</span>
                <span className="block text-sm text-soft">
                  {v.org ? `${v.org}, ` : ""}sharing since {new Date(v.since * 1000).toLocaleDateString(undefined, { month: "long", day: "numeric" })}
                </span>
              </span>
              <button className="btn btn-secondary !w-auto !py-2 text-sm" onClick={() => stop(v)}>
                Stop sharing
              </button>
            </li>
          ))}
        </ul>
      )}

      {groupOffer && (
        <div className="mt-4 rounded-[14px] bg-p-sky p-3 text-sm">
          <p className="font-extrabold">{group} pays for your Chirp</p>
          <p className="mt-1 text-soft">Share your minutes and completed skills with them, so they can see how your practice is going. Never your chats.</p>
          <button className="btn btn-primary mt-3 sm:!w-auto" disabled={busy} onClick={joinGroup}>
            Share with {group}
          </button>
        </div>
      )}

      {code ? (
        <div className="mt-4 rounded-[14px] border-2 border-dashed border-hair p-4 text-center">
          <p className="text-sm text-soft">Give this code to your therapist or program leader</p>
          <p className="mt-1 font-display text-4xl font-extrabold tracking-[0.2em]" aria-label={code.code.split("").join(" ")}>
            {code.code}
          </p>
          <p className="mt-1 text-xs text-soft">
            It works once, until {new Date(code.expires * 1000).toLocaleString(undefined, { weekday: "long", hour: "numeric", minute: "2-digit" })}. Sharing starts when they enter it.
          </p>
        </div>
      ) : (
        <button className="btn btn-primary mt-4 sm:!w-auto" disabled={busy} onClick={make}>
          {viewers?.length ? "Share with someone else" : "Get a sharing code"}
        </button>
      )}
      {err && <p className="mt-2 text-sm font-bold text-coral-ink">{err}</p>}
      <p className="mt-3 text-xs text-soft">You can stop sharing at any time. Nothing is shared until you give someone a code.</p>
    </div>
  );
}
