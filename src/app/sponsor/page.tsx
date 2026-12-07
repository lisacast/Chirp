"use client";

import Link from "next/link";
import { useCallback, useEffect, useState } from "react";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { PrintIcon } from "@/components/Icons";
import { GIFT_PRICE, giftPost } from "@/lib/gift";
import { getSkill } from "@/data/skills";

interface Usage {
  since: number;
  days: number[];
  minutesWeek: number;
  skillsDone: number;
  skills: { id: string; n: number }[];
  lastActive: string | null;
}
interface Seat {
  id: number;
  code: string;
  label: string;
  joined: number | null;
  usage?: Usage | null;
}

const skillName = (id: string) => getSkill(id)?.name ?? id.replace(/-/g, " ").replace(/^./, (c) => c.toUpperCase());
const lastSeen = (d: string | null) => {
  if (!d) return "Not active yet";
  const days = Math.round((Date.parse(new Date().toISOString().slice(0, 10)) - Date.parse(d)) / 86400000);
  return days <= 0 ? "Active today" : days === 1 ? "Active yesterday" : `Last active ${days} days ago`;
};

/** One person's last 14 days: a tiny bar per day, minutes on hover. */
function Bars({ days }: { days: number[] }) {
  const max = Math.max(10, ...days);
  return (
    <div className="flex h-8 items-end gap-[3px]" role="img" aria-label={`Minutes per day for the last 14 days: ${days.join(", ")}`}>
      {days.map((m, i) => (
        <span key={i} title={`${m} min`} className={`w-[7px] rounded-t-[3px] ${m ? "bg-purple" : "bg-hair"}`} style={{ height: `${Math.max(3, Math.round((m / max) * 32))}px` }} />
      ))}
    </div>
  );
}
interface Data {
  kind: "gift" | "group" | "invoice";
  plan: "monthly" | "yearly";
  name: string;
  email: string;
  groupName: string;
  recipientName: string;
  recipientEmail: string;
  message: string;
  billing: string;
  canPortal: boolean;
  seats: Seat[];
}

const day = (t: number) => new Date(t * 1000).toLocaleDateString(undefined, { month: "short", day: "numeric", year: "numeric" });
const redeemUrl = (code: string) => `https://playchirp.com/redeem/?code=${code}`;

function copy(text: string) {
  try {
    navigator.clipboard.writeText(text);
  } catch {}
}

const BILLING: Record<string, string> = {
  waiting: "Not started yet. Billing begins when the first code is opened.",
  trialing: "Free trial running. Billing starts when it ends.",
  active: "Active and paid up.",
  past_due: "Your last payment didn't go through. Please update your card in Billing.",
  incomplete: "Your card needs attention. Please update it in Billing.",
  canceled: "Canceled. Codes that were in use no longer give access.",
  invoice: "Billed by invoice under your partner agreement.",
};

export default function Sponsor() {
  const [k, setK] = useState("");
  const [d, setD] = useState<Data | null>(null);
  const [error, setError] = useState("");
  const [isNew, setIsNew] = useState(false);
  const [loading, setLoading] = useState(true);
  const [lostEmail, setLostEmail] = useState("");
  const [lostSent, setLostSent] = useState(false);
  const [sendTo, setSendTo] = useState("");
  const [toast, setToast] = useState("");
  const [more, setMore] = useState(5);
  const [confirm, setConfirm] = useState<number | null>(null);
  const [printSeats, setPrintSeats] = useState<Seat[]>([]);

  const say = (m: string) => {
    setToast(m);
    setTimeout(() => setToast(""), 2200);
  };

  const act = useCallback(
    async (action: string, body: object = {}) => {
      const r = await giftPost<Data & { url?: string; ok?: boolean }>(action, { k, ...body });
      if (r.error) {
        say(r.error);
        return null;
      }
      if (r.seats) setD(r);
      return r;
    },
    [k],
  );

  useEffect(() => {
    const m = location.hash.match(/k=([a-f0-9]{48})/);
    setIsNew(new URLSearchParams(location.search).get("new") === "1");
    if (!m) {
      setLoading(false);
      return;
    }
    setK(m[1]);
    giftPost<Data>("manage", { k: m[1] }).then((r) => {
      setLoading(false);
      if (r.error) setError(r.error);
      else {
        setD(r);
        setSendTo(r.recipientEmail || "");
      }
    });
  }, []);

  function printCards(seats: Seat[]) {
    setPrintSeats(seats);
    setTimeout(() => window.print(), 50);
  }

  const inviteText = (code: string) =>
    d?.kind === "gift"
      ? `I got you Chirp, a friendly guide for practicing DBT skills. It's all paid for. Open it here: ${redeemUrl(code)} (code ${code}). There's nothing to download, and it's a space that's all your own.`
      : `${d?.groupName || d?.name} is covering Chirp for you, a friendly guide for practicing DBT skills between sessions. There's nothing to pay. Open it here: ${redeemUrl(code)} (code ${code}). Your chats are private and never saved.`;

  // ----- No link, or a bad link -----
  if (!loading && !d) {
    return (
      <Shell gated={false} hideNav>
        <div className="mx-auto w-full max-w-md text-center">
          <Mascot size={84} className="mx-auto" />
          <h1 className="mt-2 text-[2rem] leading-tight">Your gift or group page</h1>
          <p className="mt-1 text-soft">{error || "This page opens from the private link we emailed you when you gave Chirp or bought codes."}</p>
          <div className="card mt-5 p-5 text-left sm:p-7">
            {lostSent ? (
              <p>If that email paid for a Chirp gift or group, a fresh private link is on its way. Check your spam folder too.</p>
            ) : (
              <form
                onSubmit={async (e) => {
                  e.preventDefault();
                  await giftPost("lostlink", { email: lostEmail });
                  setLostSent(true);
                }}
                className="flex flex-col gap-3"
              >
                <label className="block">
                  <span className="text-sm font-bold">Email a fresh link to the billing email</span>
                  <input type="email" value={lostEmail} onChange={(e) => setLostEmail(e.target.value)} className="field mt-1" required />
                </label>
                <button className="btn btn-primary">Email me a fresh link</button>
              </form>
            )}
          </div>
          <p className="mt-5 text-sm">
            Want to give Chirp?{" "}
            <Link href="/gift" className="font-extrabold text-purple underline">Start a gift</Link>
          </p>
        </div>
      </Shell>
    );
  }

  if (!d) {
    return (
      <Shell gated={false} hideNav>
        <p className="py-20 text-center text-soft">Opening your page…</p>
      </Shell>
    );
  }

  const joined = d.seats.filter((s) => s.joined).length;
  const sharing = d.seats.filter((s) => s.usage);
  const price = GIFT_PRICE[d.plan];
  const title = d.kind === "gift" ? `Your gift${d.recipientName ? ` for ${d.recipientName}` : ""}` : d.groupName || "Your Chirp group";

  return (
    <Shell gated={false} hideNav width="wide">
      <div className="mx-auto w-full max-w-3xl print:hidden">
        {isNew && (
          <div className="mb-4 rounded-[20px] bg-p-mint px-5 py-4">
            <p className="font-extrabold">🎉 All set. Your card is saved and nothing has been charged.</p>
            <p className="text-sm">We emailed this page&apos;s private link to {d.email}. Bookmark it, and please keep it to yourself.</p>
          </div>
        )}

        <div className="flex items-center gap-4">
          <span className="text-5xl" aria-hidden>
            {d.kind === "gift" ? "🎁" : "👥"}
          </span>
          <div>
            <h1 className="text-[1.8rem] leading-tight sm:text-[2.3rem]">{title}</h1>
            <p className="text-soft">
              {d.kind === "gift"
                ? `${price.label} ${price.per}, starting the day they open it. Billing contact: ${d.email}.`
                : d.kind === "invoice"
                  ? `${joined} of ${d.seats.length} codes in use. Billing contact: ${d.email}.`
                  : `${joined} of ${d.seats.length} codes in use, so ${joined ? `$${(joined * price.amount).toFixed(2)} ${price.per}` : "nothing yet"}. Billing contact: ${d.email}.`}
            </p>
          </div>
        </div>

        <div className="mt-4 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-center">
          <p className="rounded-[16px] bg-p-sky px-4 py-3 text-sm">
            <b>Billing:</b> {d.kind === "gift" && d.billing === "waiting" ? "Not started yet. Billing begins the day they open the gift." : (BILLING[d.billing] ?? d.billing)}
          </p>
          {d.canPortal && (
            <button
              className="btn btn-secondary sm:!w-auto"
              onClick={async () => {
                const r = await act("billing");
                if (r?.url) location.href = r.url;
              }}
            >
              Billing, card and receipts
            </button>
          )}
        </div>

        {/* ----- Gift ----- */}
        {d.kind === "gift" &&
          d.seats.map((s) => (
            <div key={s.id} className="mt-4 grid gap-3 md:grid-cols-2">
              <div className="card p-5">
                <p className="label">Gift code</p>
                <p className="font-mono text-2xl font-extrabold tracking-wider">{s.code}</p>
                <p className="mt-1 text-sm text-soft">{s.joined ? `Opened on ${day(s.joined)}. 🎉` : "Waiting to be opened."}</p>
                {!s.joined && (
                  <div className="mt-3 flex flex-wrap gap-2">
                    <button className="btn btn-secondary !h-10 !w-auto px-4 text-sm" onClick={() => printCards([s])}>
                      <PrintIcon className="h-4 w-4" /> Print a gift card
                    </button>
                    <button
                      className="btn btn-secondary !h-10 !w-auto px-4 text-sm"
                      onClick={() => {
                        copy(inviteText(s.code));
                        say("Copied. Paste it into a text or card.");
                      }}
                    >
                      Copy a message
                    </button>
                  </div>
                )}
              </div>
              {!s.joined && (
                <form
                  className="card flex flex-col gap-2 p-5"
                  onSubmit={async (e) => {
                    e.preventDefault();
                    const r = await act("send", { email: sendTo });
                    if (r?.ok) say("Sent. We emailed your gift and note to them.");
                  }}
                >
                  <p className="label">Email the gift</p>
                  <p className="text-sm text-soft">Send it now, or come back and send it on the day. It includes your note and nothing about billing.</p>
                  <input type="email" value={sendTo} onChange={(e) => setSendTo(e.target.value)} placeholder="Their email" className="field" required />
                  <button className="btn btn-primary !h-11">Email it to them</button>
                </form>
              )}
            </div>
          ))}

        {/* ----- Group ----- */}
        {d.kind !== "gift" && (
          <>
            <div className="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
              {[
                ["Codes", d.seats.length],
                ["Joined", joined],
                ["Sharing progress", sharing.length],
                ["Minutes this week", sharing.reduce((t, s) => t + (s.usage?.minutesWeek ?? 0), 0)],
              ].map(([k, v]) => (
                <div key={k} className="card p-3 text-center">
                  <p className="font-display text-2xl font-extrabold">{v}</p>
                  <p className="text-xs font-bold text-soft">{k}</p>
                </div>
              ))}
            </div>

            <details className="card mt-3 p-4 text-sm">
              <summary className="cursor-pointer font-extrabold">How to bring people on, and what you&apos;ll see</summary>
              <ol className="mt-2 list-decimal space-y-1 pl-5">
                <li>Add a label to a code, like a first name or initials, so you know whose it is.</li>
                <li>Hand it over: tap Copy invite and text or email it, or print the cards and give them out in person.</li>
                <li>They open playchirp.com/redeem, enter the code and make their own login. There&apos;s nothing for them to pay.</li>
                <li>Their code then shows as Joined on this page. If they ticked Share, you see their minutes per day and skills completed.</li>
                <li>Someone who skipped sharing can turn it on anytime in Chirp under Settings, Share my progress.</li>
              </ol>
              <p className="mt-2 text-soft">You never see chats, moods, diary cards, notes or their email. People can stop sharing at any time, which deletes what you could see.</p>
            </details>
            <div className="mt-5 flex flex-wrap items-center justify-between gap-2">
              <h2 className="font-display text-xl font-extrabold">Codes</h2>
              <div className="flex flex-wrap gap-2">
                <button className="btn btn-secondary !h-10 !w-auto px-4 text-sm" onClick={() => printCards(d.seats.filter((s) => !s.joined))}>
                  <PrintIcon className="h-4 w-4" /> Print unused codes
                </button>
                {d.kind === "group" && (
                  <form
                    className="flex gap-2"
                    onSubmit={async (e) => {
                      e.preventDefault();
                      if (await act("more", { n: more })) say(`Added ${more} codes.`);
                    }}
                  >
                    <input type="number" min={1} max={100} value={more} onChange={(e) => setMore(Math.max(1, Math.min(100, Number(e.target.value) || 1)))} className="field !h-10 !w-20" aria-label="How many codes to add" />
                    <button className="btn btn-primary !h-10 !w-auto px-4 text-sm">Add codes</button>
                  </form>
                )}
              </div>
            </div>
            <p className="mt-1 text-sm text-soft">
              Give one code to each person. Add a label only you see, like a first name or group day. Each person&apos;s Chirp is a space that&apos;s all their own. If they choose to share, you&apos;ll see their minutes and completed skills.
            </p>
            <ul className="mt-3 grid gap-2">
              {d.seats.map((s) => (
                <li key={s.id} className="card grid gap-2 p-3 sm:grid-cols-[11rem_1fr_auto] sm:items-center">
                  <div>
                    <p className="font-mono font-extrabold tracking-wider">{s.code}</p>
                    <p className={`text-xs font-bold ${s.joined ? "text-green-ink" : "text-soft"}`}>{s.joined ? `Joined ${day(s.joined)}` : "Not used yet"}</p>
                  </div>
                  <input
                    defaultValue={s.label}
                    maxLength={40}
                    placeholder="Label (only you see this)"
                    className="field !h-10"
                    aria-label={`Label for ${s.code}`}
                    onBlur={(e) => {
                      if (e.target.value !== s.label) act("label", { seat: s.id, label: e.target.value }).then((r) => r && say("Label saved."));
                    }}
                  />
                  <div className="flex gap-2">
                    {!s.joined ? (
                      <>
                        <button
                          className="btn btn-secondary !h-10 !w-auto px-3 text-sm"
                          onClick={() => {
                            copy(inviteText(s.code));
                            say("Invite copied. Paste it into a text or email.");
                          }}
                        >
                          Copy invite
                        </button>
                        <button className="btn btn-secondary !h-10 !w-auto px-3 text-sm" title="Make a new code and retire this one" onClick={() => act("newcode", { seat: s.id }).then((r) => r && say("New code made. The old one no longer works."))}>
                          New code
                        </button>
                      </>
                    ) : confirm === s.id ? (
                      <>
                        <button
                          className="btn btn-primary !h-10 !w-auto px-3 text-sm"
                          onClick={() => {
                            setConfirm(null);
                            act("release", { seat: s.id }).then((r) => r && say("Seat freed. It has a new code to give someone else."));
                          }}
                        >
                          Yes, end their access
                        </button>
                        <button className="btn btn-secondary !h-10 !w-auto px-3 text-sm" onClick={() => setConfirm(null)}>
                          Keep
                        </button>
                      </>
                    ) : (
                      <button className="btn btn-secondary !h-10 !w-auto px-3 text-sm" onClick={() => setConfirm(s.id)}>
                        Free up this seat
                      </button>
                    )}
                  </div>
                  {s.joined && (
                    <div className="sm:col-span-3">
                      {s.usage ? (
                        <div className="grid gap-2 rounded-[14px] bg-p-mint/50 p-3 text-sm sm:grid-cols-[auto_1fr] sm:items-center sm:gap-4">
                          <Bars days={s.usage.days} />
                          <div>
                            <p>
                              <b>{s.usage.minutesWeek} min</b> this week · <b>{s.usage.skillsDone}</b> {s.usage.skillsDone === 1 ? "skill" : "skills"} completed in 14 days · {lastSeen(s.usage.lastActive)}
                            </p>
                            {s.usage.skills.length > 0 && <p className="mt-1 text-soft">{s.usage.skills.map((k) => `${skillName(k.id)}${k.n > 1 ? ` ×${k.n}` : ""}`).join(", ")}</p>}
                          </div>
                        </div>
                      ) : (
                        <p className="rounded-[14px] bg-p-yellow/60 px-3 py-2 text-sm">Joined, not sharing progress. They can turn it on in Chirp under Settings, Share my progress.</p>
                      )}
                    </div>
                  )}
                </li>
              ))}
            </ul>
          </>
        )}

        <p className="mt-6 text-center text-xs text-soft">
          Questions about billing? Email {d.kind === "invoice" ? "partners@playchirp.com" : "support@playchirp.com"}. Chirp is for ages 13+ and is a skills app, not a medical service.
        </p>
      </div>

      {/* Printable gift cards */}
      <div className="hidden print:block">
        {printSeats.map((s) => (
          <div key={s.id} className="mb-6 break-inside-avoid rounded-[24px] border-2 border-[#e8e4da] p-8 text-center">
            <p className="text-5xl">{d.kind === "gift" ? "🎁" : "🐦"}</p>
            <h2 className="mt-2 font-display text-3xl font-extrabold">
              {d.kind === "gift" ? `A Chirp gift ${d.recipientName ? `for ${d.recipientName} ` : ""}from ${d.name}` : `Chirp, provided by ${d.groupName || d.name}`}
            </h2>
            {d.kind === "gift" && d.message && <p className="mx-auto mt-3 max-w-md text-lg">&ldquo;{d.message}&rdquo;</p>}
            <p className="mx-auto mt-3 max-w-md">A friendly guide for practicing DBT skills for stress, big feelings and relationships. It&apos;s all paid for.</p>
            <p className="mt-4 text-sm">Go to playchirp.com/redeem and enter</p>
            <p className="whitespace-nowrap font-mono text-2xl font-extrabold tracking-widest sm:text-3xl">{s.code}</p>
            <p className="mt-4 text-xs">For ages 13 and up. Chats are private and never saved. Chirp is not a medical or crisis service.</p>
          </div>
        ))}
      </div>

      {toast && (
        <div role="status" className="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full bg-ink px-5 py-3 text-sm font-bold text-white shadow-lg print:hidden md:bottom-8">
          {toast}
        </div>
      )}
    </Shell>
  );
}
