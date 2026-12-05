"use client";

// Progress sharing with a clinician (Chirp Pro) or program (Chirp Pro+).
// Only when the member has chosen to share: active minutes per day and skills completed.
// Never chats, moods, notes or anything typed. See public/api/progress.php.
import { dayKey } from "./profile";

const API = "/api/progress.php";
const FLAG = "chirp.sharing";

export interface Viewer {
  id: number;
  name: string;
  org: string;
  kind: string;
  since: number;
}

async function post<T>(action: string, body: object = {}): Promise<T & { error?: string }> {
  try {
    const r = await fetch(`${API}?action=${action}`, { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
    return (await r.json().catch(() => ({}))) as T & { error?: string };
  } catch {
    return { error: "We couldn't connect. Please check your internet and try again." } as T & { error?: string };
  }
}

function setFlag(on: boolean) {
  try {
    sessionStorage.setItem(FLAG, JSON.stringify({ on, at: Date.now() }));
  } catch {}
}

/** Is this member sharing? Cached for 10 minutes so the app doesn't ask on every page. */
async function isSharing(): Promise<boolean> {
  try {
    const c = JSON.parse(sessionStorage.getItem(FLAG) || "null");
    if (c && Date.now() - c.at < 10 * 60_000) return !!c.on;
  } catch {}
  const s = await shareStatus();
  return s.sharing;
}

export async function shareStatus(): Promise<{ sharing: boolean; viewers: Viewer[]; error?: string }> {
  try {
    const r = await fetch(`${API}?action=status`, { credentials: "same-origin", cache: "no-store" });
    const d = await r.json();
    if (!r.ok) throw new Error(d.error);
    setFlag(!!d.sharing);
    return { sharing: !!d.sharing, viewers: d.viewers ?? [] };
  } catch {
    setFlag(false);
    return { sharing: false, viewers: [], error: "Sharing isn't available right now." };
  }
}

/** Share time and skills with the group or partner that pays for this member's Chirp. */
export async function shareWithGroup() {
  const d = await post<{ viewers?: Viewer[] }>("group");
  if (d.viewers) setFlag(d.viewers.length > 0);
  return d;
}

export const shareCode = () => post<{ code?: string; expires?: number }>("code");

export async function stopSharing(id: number) {
  const d = await post<{ viewers?: Viewer[] }>("unlink", { id });
  setFlag(!!d.viewers?.length);
  return d;
}

/** A skill was completed: tell the clinician, if the member is sharing. */
export function shareSkill(skillId: string) {
  isSharing().then((on) => {
    if (on) post("skill", { id: skillId, day: dayKey() });
  });
}

let started = false;
/** Count active minutes (page visible and used in the last 2 minutes), only while sharing. */
export function startActiveTime() {
  if (started || typeof window === "undefined") return;
  started = true;
  let lastInput = Date.now();
  const mark = () => (lastInput = Date.now());
  ["pointerdown", "keydown", "scroll", "touchstart"].forEach((e) => window.addEventListener(e, mark, { passive: true }));
  setInterval(async () => {
    if (document.visibilityState !== "visible" || Date.now() - lastInput > 120_000) return;
    if (!(await isSharing())) return;
    const d = await post<{ sharing?: boolean }>("ping", { seconds: 60, day: dayKey() });
    if (d.sharing === false) setFlag(false);
  }, 60_000);
}
