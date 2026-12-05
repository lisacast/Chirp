"use client";

// Talks to /api/account.php. The sign-in cookie is HttpOnly, so the page only
// learns "signed in with access" by asking the server.

export interface Account {
  signedIn: boolean;
  access: boolean;
  email?: string;
  plan?: "monthly" | "yearly" | null;
  status?: string;
  trialEnd?: number | null;
  /** Set when someone else pays: a Gift Chirp or a group/partner seat. */
  sponsor?: { kind: "gift" | "group"; from: string; active: boolean; canShare?: boolean } | null;
  ownBilling?: boolean;
}

const CACHE = "chirp.account";
const API = "/api/account.php";

// Local preview (npm run dev / static preview) has no PHP: treat it as signed in.
const isLocal = () => typeof location !== "undefined" && /^(localhost|127\.0\.0\.1|\[::1\])$/.test(location.hostname);

export async function getAccount(fresh = false): Promise<Account> {
  if (!fresh) {
    try {
      const c = JSON.parse(sessionStorage.getItem(CACHE) || "null");
      if (c && Date.now() - c.at < 5 * 60_000) return c.a as Account;
    } catch {}
  }
  try {
    const r = await fetch(`${API}?action=me`, { cache: "no-store", credentials: "same-origin" });
    if (!r.ok) throw new Error(String(r.status));
    const a = (await r.json()) as Account;
    try {
      sessionStorage.setItem(CACHE, JSON.stringify({ at: Date.now(), a }));
    } catch {}
    return a;
  } catch {
    if (isLocal()) return { signedIn: true, access: true, email: "preview@playchirp.com", plan: "monthly", status: "trialing", trialEnd: Math.floor(Date.now() / 1000) + 12 * 86400 };
    return { signedIn: false, access: false };
  }
}

export function forgetAccount() {
  try {
    sessionStorage.removeItem(CACHE);
  } catch {}
}

export async function accountPost<T = Record<string, unknown>>(action: string, body: object = {}): Promise<T & { error?: string }> {
  try {
    const r = await fetch(`${API}?action=${action}`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "same-origin",
      body: JSON.stringify(body),
    });
    const data = await r.json().catch(() => ({}));
    return data as T & { error?: string };
  } catch {
    return { error: "We couldn't connect. Please check your internet and try again." } as T & { error?: string };
  }
}

export async function logOut() {
  await accountPost("logout");
  forgetAccount();
  location.href = "/";
}
