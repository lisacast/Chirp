"use client";

import { useEffect, useState } from "react";

/**
 * Dated offers and the copyright year. Everything switches by itself at midnight Pacific,
 * so nobody has to upload anything. The server side (what Stripe is told) is public/api/offer-lib.php:
 * keep the dates the same in both.
 */
export const JAN_START = Date.UTC(2027, 0, 1, 8); // Jan 1, 2027, 12:00 AM Pacific
export const JAN_END = Date.UTC(2027, 1, 1, 8); // Feb 1, 2027, 12:00 AM Pacific
const TRIAL = 14;
const JAN_TRIAL = 30;

export type Phase = "before" | "january" | "after";
export const phaseAt = (t: number): Phase => (t < JAN_START ? "before" : t < JAN_END ? "january" : "after");

/**
 * Where we are in the calendar, or null in the built HTML and before the page wakes up
 * (which always says 14 days, the regular trial). Rechecks at each switch and when a tab is reopened.
 */
export function usePhase(): Phase | null {
  const [phase, setPhase] = useState<Phase | null>(null);
  useEffect(() => {
    let timer: ReturnType<typeof setTimeout> | undefined;
    const check = () => {
      const now = Date.now();
      setPhase(phaseAt(now));
      clearTimeout(timer);
      const next = [JAN_START, JAN_END].find((t) => t > now);
      if (next && next - now < 86_400_000) timer = setTimeout(check, next - now + 50);
    };
    check();
    document.addEventListener("visibilitychange", check);
    return () => {
      clearTimeout(timer);
      document.removeEventListener("visibilitychange", check);
    };
  }, []);
  return phase;
}

/** Days in the free trial for someone who joins right now: 30 in January 2027, otherwise 14. */
export const useTrialDays = () => (usePhase() === "january" ? JAN_TRIAL : TRIAL);

/** Swaps the trial length in a sentence about Chirp's own free trial. */
export const trialText = (s: string, days: number) => (days === TRIAL ? s : s.replace(/\b14([- ]days?)\b/g, `${days}$1`));
