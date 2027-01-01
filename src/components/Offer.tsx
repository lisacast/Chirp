"use client";

import { useEffect, useState } from "react";
import { trialText, useTrialDays } from "@/lib/offer";

/** The number of free trial days today (14, or 30 while the January 2027 offer runs). */
export function TrialDays() {
  return <>{useTrialDays()}</>;
}

/** A sentence that mentions "14 days" or "14-day", with the right number for today. */
export function TrialText({ children }: { children: string }) {
  return <>{trialText(children, useTrialDays())}</>;
}

/** The copyright year in Pacific time, so it changes at midnight on January 1. */
export function CopyrightYear() {
  const [year, setYear] = useState("2027");
  useEffect(() => {
    const set = () => setYear(new Intl.DateTimeFormat("en-US", { year: "numeric", timeZone: "America/Los_Angeles" }).format(new Date()));
    set();
    document.addEventListener("visibilitychange", set);
    return () => document.removeEventListener("visibilitychange", set);
  }, []);
  return <>{year}</>;
}
