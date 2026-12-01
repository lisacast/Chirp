"use client";

import { useEffect, useState } from "react";
import Mascot from "@/components/Mascot";

type Platform = "ios" | "android" | "desktop";
interface InstallEvent extends Event {
  prompt: () => Promise<void>;
  userChoice: Promise<{ outcome: string }>;
}

const DISMISS = "chirp.a2hs.dismissed";

/** "Add Chirp to your home screen": a one-tap install where the browser allows it, simple steps where it doesn't. */
export default function AddToHomeScreen({ dismissible = false, className = "" }: { dismissible?: boolean; className?: string }) {
  const [platform, setPlatform] = useState<Platform | null>(null);
  const [installed, setInstalled] = useState(false);
  const [hidden, setHidden] = useState(false);
  const [evt, setEvt] = useState<InstallEvent | null>(null);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    const ua = navigator.userAgent;
    const ios = /iPhone|iPad|iPod/i.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    setPlatform(ios ? "ios" : /Android/i.test(ua) ? "android" : "desktop");
    setInstalled(window.matchMedia("(display-mode: standalone)").matches || (navigator as Navigator & { standalone?: boolean }).standalone === true);
    try {
      if (dismissible && localStorage.getItem(DISMISS)) setHidden(true);
    } catch {}
    const onPrompt = (e: Event) => {
      e.preventDefault();
      setEvt(e as InstallEvent);
    };
    const onInstalled = () => setInstalled(true);
    window.addEventListener("beforeinstallprompt", onPrompt);
    window.addEventListener("appinstalled", onInstalled);
    return () => {
      window.removeEventListener("beforeinstallprompt", onPrompt);
      window.removeEventListener("appinstalled", onInstalled);
    };
  }, [dismissible]);

  if (!platform || installed || hidden) return null;

  const install = async () => {
    if (evt) {
      await evt.prompt();
      await evt.userChoice.catch(() => null);
      setEvt(null);
    } else setOpen((o) => !o);
  };

  const steps =
    platform === "ios"
      ? ["Open playchirp.com in Safari.", "Tap the Share button (the square with an arrow pointing up).", "Scroll down and tap “Add to Home Screen”, then tap Add."]
      : platform === "android"
        ? ["Open playchirp.com in Chrome.", "Tap the ⋮ menu in the top right corner.", "Tap “Add to Home screen” or “Install app”, then tap Install."]
        : ["Open Chirp on your phone at playchirp.com.", "On iPhone, tap Share, then “Add to Home Screen”.", "On Android, tap the ⋮ menu, then “Install app”."];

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
          <p className="font-display text-lg font-extrabold leading-tight">Add Chirp to your home screen</p>
          <p className="text-sm text-soft">Open Chirp in one tap, just like an app. It&apos;s free and takes about 10 seconds.</p>
        </div>
      </div>
      <button type="button" onClick={install} className="btn btn-primary sm:!w-auto sm:self-start sm:px-6" aria-expanded={evt ? undefined : open}>
        {evt ? "Add to home screen" : open ? "Hide the steps" : "Show me how"}
      </button>
      {open && !evt && (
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
