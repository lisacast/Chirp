"use client";

import { useEffect, useState } from "react";
import Mascot from "@/components/Mascot";

type Platform = "ios" | "android" | "desktop";

const DISMISS = "chirp.a2hs.dismissed";

/**
 * "Add a Chirp shortcut to your home screen". Chirp is a website, not an installed app:
 * the shortcut just opens playchirp.com, where people log in. Plain steps only, no browser
 * "Install app" prompt (owner 2026-12-03: that wording confused people).
 */
export default function AddToHomeScreen({ dismissible = false, className = "" }: { dismissible?: boolean; className?: string }) {
  const [platform, setPlatform] = useState<Platform | null>(null);
  const [onHomeScreen, setOnHomeScreen] = useState(false);
  const [hidden, setHidden] = useState(false);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    const ua = navigator.userAgent;
    const ios = /iPhone|iPad|iPod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    setPlatform(ios ? "ios" : /Android/i.test(ua) ? "android" : "desktop");
    setOnHomeScreen(window.matchMedia("(display-mode: standalone)").matches || (navigator as Navigator & { standalone?: boolean }).standalone === true);
    try {
      if (dismissible && localStorage.getItem(DISMISS)) setHidden(true);
    } catch {}
  }, [dismissible]);

  if (!platform || onHomeScreen || hidden) return null;

  const steps =
    platform === "ios"
      ? ["Open playchirp.com in Safari.", "Tap Share (the square with an arrow pointing up).", "Tap “Add to Home Screen”, then tap Add."]
      : platform === "android"
        ? ["Open playchirp.com in Chrome.", "Tap the ⋮ menu in the top right corner.", "Tap “Add to Home screen” and confirm."]
        : ["On your phone, open playchirp.com.", "iPhone: in Safari, tap Share, then “Add to Home Screen”.", "Android: in Chrome, tap ⋮, then “Add to Home screen”."];

  return (
    <div className={`card relative flex flex-col gap-3 p-4 sm:p-5 ${className}`}>
      {dismissible && (
        <button
          type="button"
          aria-label="Hide this tip"
          onClick={() => {
            setHidden(true);
            try {
              localStorage.setItem(DISMISS, "1");
            } catch {}
          }}
          className="absolute right-3 top-3 flex h-8 w-8 items-center justify-center rounded-full text-soft hover:bg-page"
        >
          ✕
        </button>
      )}
      <div className="flex items-center gap-3 pr-8">
        <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl" style={{ background: "linear-gradient(135deg,#C8E5FF,#E4D8FF 55%,#FFD6E6)" }}>
          <Mascot size={46} />
        </span>
        <div>
          <p className="font-display text-lg font-extrabold leading-tight">Add a Chirp shortcut to your home screen</p>
          <p className="text-sm text-soft">It opens the Chirp website, where you log in. Nothing to download, and it takes about 10 seconds.</p>
        </div>
      </div>
      <button type="button" onClick={() => setOpen((o) => !o)} className="btn btn-primary sm:!w-auto sm:self-start sm:px-6" aria-expanded={open}>
        {open ? "Hide the steps" : "Show me how"}
      </button>
      {open && (
        <ol className="space-y-2 rounded-2xl bg-p-sky p-4 text-sm">
          {steps.map((s, i) => (
            <li key={s} className="flex items-start gap-3">
              <span className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white font-extrabold text-purple">{i + 1}</span>
              <span>{s}</span>
            </li>
          ))}
        </ol>
      )}
    </div>
  );
}
