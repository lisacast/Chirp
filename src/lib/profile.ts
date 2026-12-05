"use client";

import { track } from "./track";
import { shareSkill } from "./share"; // clients: only sent when the member chose to share

// On-device profile. Nothing here leaves the person's browser, except that a member who
// chose to share progress with a clinician sends which skills they completed (see share.ts).

export interface Profile {
  agreedAt?: string; // passed the age check and accepted the terms
  termsVersion?: number; // which version of the terms and age check was accepted
  ageBlocked?: boolean; // age check showed under 13: the Service stays closed on this device
  nickname?: string;
  mood?: string;
  moodDate?: string;
  practiced: string[]; // skill ids
  favorites?: string[]; // skill ids saved to the coping kit
  activeDays?: string[]; // YYYY-MM-DD dates with any practice (last 90)
  moods?: Record<string, string>; // YYYY-MM-DD -> mood (last 30)
  listened?: string[]; // meditation ids finished
  read?: string[]; // article slugs read
  bingoLines?: number; // lines already celebrated
  off?: string[]; // optional features turned off on the "All features" screen
  helper?: boolean; // Helper tips switch
  talk?: "everyday" | "dbt"; // How Chirp talks, as the member chose it (settings, chat start or chat shortcut)
  talkSuggested?: "everyday" | "dbt"; // Default from a linked clinician's Default settings, used until the member chooses
  talkBy?: string; // Who suggested it (clinician name or practice)
  talkAsked?: boolean; // The one-time "How should Chirp chat with you?" question was shown and answered or closed
  log?: Record<string, string[]>; // YYYY-MM-DD -> kinds of things done that day (mood, tool, skill, meditate, read, chat)
}

/** Note what kind of thing the person did today (drives Today's plan). Keeps 60 days. */
export function logToday(kind: string): Profile {
  const p = loadProfile();
  const k = dayKey();
  const log = { ...(p.log ?? {}) };
  const today = log[k] ?? [];
  if (!today.includes(kind)) log[k] = [...today, kind];
  const keys = Object.keys(log).sort();
  for (const old of keys.slice(0, Math.max(0, keys.length - 60))) delete log[old];
  p.log = log;
  saveProfile(p);
  return p;
}

export const doneToday = (p: Profile | null, kind: string) => !!p?.log?.[dayKey()]?.includes(kind);

export function dayKey(d = new Date()): string {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
}

/** Record that the person did something today (for the streak). */
export function markActive(): Profile {
  const p = loadProfile();
  const today = dayKey();
  const days = p.activeDays ?? [];
  if (!days.includes(today)) p.activeDays = [...days, today].slice(-90);
  saveProfile(p);
  return p;
}

/** Consecutive days of practice ending today or yesterday. */
export function streak(p: Profile): number {
  const set = new Set(p.activeDays ?? []);
  const d = new Date();
  if (!set.has(dayKey(d))) d.setDate(d.getDate() - 1);
  let n = 0;
  while (set.has(dayKey(d))) {
    n++;
    d.setDate(d.getDate() - 1);
  }
  return n;
}

function addTo(list: string[] | undefined, id: string, max = 200): string[] {
  const l = list ?? [];
  return l.includes(id) ? l : [...l, id].slice(-max);
}

export function toggleFavorite(id: string): Profile {
  const p = loadProfile();
  const f = p.favorites ?? [];
  p.favorites = f.includes(id) ? f.filter((x) => x !== id) : [...f, id];
  saveProfile(p);
  return p;
}

export function markListened(id: string, skillId?: string): Profile {
  const p = loadProfile();
  p.listened = addTo(p.listened, id);
  p.log = { ...(p.log ?? {}), [dayKey()]: [...new Set([...(p.log?.[dayKey()] ?? []), "meditate"])] };
  if (skillId && !p.practiced.includes(skillId)) p.practiced = [...p.practiced, skillId];
  saveProfile(p);
  if (skillId) shareSkill(skillId); // clients
  return markActive();
}

export function markRead(slug: string): Profile {
  const p = loadProfile();
  p.read = addTo(p.read, slug);
  p.log = { ...(p.log ?? {}), [dayKey()]: [...new Set([...(p.log?.[dayKey()] ?? []), "read"])] };
  saveProfile(p);
  return p;
}

const KEY = "playchirp.profile.v1";
export const TERMS_VERSION = 2;

export function hasAgreed(p: Profile): boolean {
  return !!p.agreedAt && p.termsVersion === TERMS_VERSION && !p.ageBlocked;
}

export function loadProfile(): Profile {
  try {
    const raw = localStorage.getItem(KEY);
    if (raw) return { practiced: [], ...JSON.parse(raw) };
  } catch {}
  return { practiced: [] };
}

export function saveProfile(p: Profile) {
  try {
    localStorage.setItem(KEY, JSON.stringify(p));
  } catch {}
}

export function updateProfile(patch: Partial<Profile>): Profile {
  const next = { ...loadProfile(), ...patch };
  saveProfile(next);
  return next;
}

export function markPracticed(skillId: string): Profile {
  const p = loadProfile();
  if (!p.practiced.includes(skillId)) {
    p.practiced = [...p.practiced, skillId];
    track("practiced", skillId);
  }
  p.log = { ...(p.log ?? {}), [dayKey()]: [...new Set([...(p.log?.[dayKey()] ?? []), "skill"])] };
  saveProfile(p);
  shareSkill(skillId); // clients
  return markActive();
}

export function clearProfile() {
  try {
    localStorage.removeItem(KEY);
    sessionStorage.clear();
  } catch {}
}

export function todaysMood(p: Profile): string | undefined {
  return p.moodDate === new Date().toDateString() ? p.mood : undefined;
}
