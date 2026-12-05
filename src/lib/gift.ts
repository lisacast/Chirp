"use client";

// Talks to /api/gift.php: Gift Chirp, group codes and the private sponsor page.

export async function giftPost<T = Record<string, unknown>>(action: string, body: object = {}): Promise<T & { error?: string }> {
  try {
    const r = await fetch(`/api/gift.php?action=${action}`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      credentials: "same-origin",
      body: JSON.stringify(body),
    });
    const data = await r.json().catch(() => ({ error: "Something went wrong. Please try again." }));
    return data as T & { error?: string };
  } catch {
    return { error: "We couldn't connect. Please check your internet and try again." } as T & { error?: string };
  }
}

/** The December 2026 Gift Chirp campaign runs until the end of the year (Pacific time). */
export const GIFT_CAMPAIGN_END = Date.UTC(2027, 0, 1, 8);
export const giftCampaignOn = () => Date.now() < GIFT_CAMPAIGN_END;

export const GIFT_PRICE = { monthly: { amount: 4.99, label: "$4.99", per: "a month" }, yearly: { amount: 49.99, label: "$49.99", per: "a year" } } as const;
