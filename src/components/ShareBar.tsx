"use client";

import { useEffect, useState } from "react";
import { track } from "@/lib/track";

const SITE = "https://playchirp.com";

/** Share buttons for public pages: the phone's own share sheet, copy link, Facebook, LinkedIn and email. */
export default function ShareBar({ title, path, className = "", label }: { title: string; path: string; className?: string; label?: string }) {
  const url = SITE + path;
  const [native, setNative] = useState(false);
  const [copied, setCopied] = useState(false);
  useEffect(() => setNative(typeof navigator !== "undefined" && typeof navigator.share === "function"), []);

  const e = encodeURIComponent;
  const chip = "inline-flex h-10 items-center rounded-full border border-hair bg-white px-4 text-sm font-extrabold text-ink hover:border-[#d9d6ce]";
  const copy = async () => {
    try {
      await navigator.clipboard.writeText(url);
      setCopied(true);
      setTimeout(() => setCopied(false), 2500);
    } catch {
      window.prompt("Copy this link", url);
    }
    track("share", "copy");
  };

  return (
    <div className={`flex flex-wrap items-center gap-2 ${className}`}>
      {label && <p className="w-full font-extrabold">{label}</p>}
      {native && (
        <button
          type="button"
          className={`${chip} !border-transparent bg-yellow`}
          onClick={() => {
            track("share", "native");
            navigator.share({ title, url }).catch(() => {});
          }}
        >
          Share
        </button>
      )}
      <button type="button" className={chip} onClick={copy} aria-live="polite">
        {copied ? "Link copied" : "Copy link"}
      </button>
      <a className={chip} href={`https://www.facebook.com/sharer/sharer.php?u=${e(url)}`} target="_blank" rel="noopener" onClick={() => track("share", "facebook")}>
        Facebook
      </a>
      <a className={chip} href={`https://www.linkedin.com/sharing/share-offsite/?url=${e(url)}`} target="_blank" rel="noopener" onClick={() => track("share", "linkedin")}>
        LinkedIn
      </a>
      <a className={chip} href={`mailto:?subject=${e(title)}&body=${e(`I thought you might like this: ${title}\n${url}`)}`} onClick={() => track("share", "email")}>
        Email
      </a>
    </div>
  );
}
