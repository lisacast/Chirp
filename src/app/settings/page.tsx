"use client";

import AddToHomeScreen from "@/components/AddToHomeScreen";
import ShareProgress from "@/components/ShareProgress"; // clients
import { useEffect, useState } from "react";
import Shell from "@/components/Shell";
import PageHeader from "@/components/PageHeader";
import TalkSwitch, { syncTalkDefault } from "@/components/TalkSwitch";
import { FEATURES, isOn, setFeature } from "@/lib/features";
import { accountPost, getAccount, logOut, type Account } from "@/lib/account";
import { clearProfile, loadProfile, updateProfile, type Profile } from "@/lib/profile";
import { PRODUCT_HUNT_URL, TRUSTPILOT_URL } from "@/components/ProductHuntBadge";

function Switch({ on, onChange, label }: { on: boolean; onChange: (v: boolean) => void; label: string }) {
  return (
    <button role="switch" aria-checked={on} aria-label={label} onClick={() => onChange(!on)} className={`flex h-8 w-14 shrink-0 items-center rounded-full p-1 ${on ? "justify-end bg-purple" : "justify-start bg-[#d9d6ce]"}`}>
      <span className="h-6 w-6 rounded-full bg-white" />
    </button>
  );
}

export default function SettingsPage() {
  const [p, setP] = useState<Profile | null>(null);
  const [name, setName] = useState("");
  const [saved, setSaved] = useState(false);
  const [acct, setAcct] = useState<Account | null>(null);
  const [billErr, setBillErr] = useState("");
  const [covered, setCovered] = useState(false);
  useEffect(() => {
    getAccount(true).then(setAcct);
    setCovered(new URLSearchParams(location.search).get("covered") === "1");
  }, []);
  useEffect(() => {
    const pr = loadProfile();
    setP(pr);
    setName(pr.nickname ?? "");
    syncTalkDefault().then(() => setP(loadProfile()));
    const on = () => setP(loadProfile());
    window.addEventListener("chirp:talk", on);
    return () => window.removeEventListener("chirp:talk", on);
  }, []);

  return (
    <Shell width="medium">
      <PageHeader art="practice" icon="⚙️" title="All features" kicker="Turn things on or off. Turning one off hides it; nothing is deleted." />

      <section className="card mb-6 p-5" aria-labelledby="talk-h" data-help="settings-talk">
        <h2 id="talk-h" className="font-display text-xl font-extrabold">How Chirp talks</h2>
        <p className="mb-3 mt-0.5 text-sm text-soft">Pick the words Chirp uses in chat. You can switch any time, here or at the top of the chat.</p>
        <TalkSwitch />
        {p?.talkSuggested && p.talkBy && (
          <p className="mt-2 text-xs text-soft">
            {p.talkBy} suggests {p.talkSuggested === "dbt" ? "DBT terms" : "plain talk"}.{p.talk ? " Your own choice comes first." : " Chirp uses that until you pick one."}
          </p>
        )}
      </section>

      <ul className="card divide-y divide-hair overflow-hidden">
        {FEATURES.map((f) => {
          const on = isOn(p, f.id);
          return (
            <li key={f.id} className="flex items-center gap-3 p-4">
              <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] text-2xl" style={{ background: f.tint }} aria-hidden>
                {f.emoji}
              </span>
              <span className="min-w-0 flex-1">
                <span className="block font-extrabold">{f.name}</span>
                <span className="block text-sm text-soft">{f.desc}</span>
              </span>
              <Switch on={on} label={f.name} onChange={(v) => setP(setFeature(f.id, v))} />
            </li>
          );
        })}
      </ul>

      <h2 className="mt-8 font-display text-xl font-extrabold">Home screen shortcut</h2>
      <AddToHomeScreen className="mt-3" />

      <h2 className="mt-8 font-display text-xl font-extrabold">Membership</h2>
      <div className="card mt-3 p-5">
        <p className="text-sm text-soft">Signed in as</p>
        <p className="font-extrabold">{acct?.email ?? "…"}</p>
        {acct?.sponsor?.active && (
          <p className="mt-2 rounded-[14px] bg-p-mint px-3 py-2 text-sm">
            {acct.sponsor.kind === "gift" ? `🎁 A gift from ${acct.sponsor.from}.` : `🎟️ Provided by ${acct.sponsor.from}.`} They take care of billing, so you&apos;ll never get a bill from Chirp. They never see your chats{acct.sponsor.kind === "gift" ? " or progress" : ", and see your minutes and skills only if you share them below"}.
          </p>
        )}
        {acct?.sponsor && !acct.sponsor.active && !acct.access && (
          <p className="mt-2 rounded-[14px] bg-p-yellow px-3 py-2 text-sm">
            The membership {acct.sponsor.kind === "gift" ? `${acct.sponsor.from} gave you` : `from ${acct.sponsor.from}`} has ended. You can start your own anytime from the Join page.
          </p>
        )}
        {covered && acct?.ownBilling && acct.sponsor?.active && (
          <p className="mt-2 rounded-[14px] bg-p-yellow px-3 py-2 text-sm font-bold">
            You also have your own paid membership. Tap the button below to cancel it so you aren&apos;t paying twice.
          </p>
        )}
        <p className="mt-2 text-sm">
          {acct?.status === "trialing" && acct.trialEnd
            ? `Free trial until ${new Date(acct.trialEnd * 1000).toLocaleDateString(undefined, { month: "long", day: "numeric" })}, then ${acct.plan === "yearly" ? "$49.99 a year" : "$4.99 a month"}.`
            : acct?.status === "comp"
              ? "Complimentary membership."
              : acct?.status === "active"
                ? `Active, ${acct.plan === "yearly" ? "$49.99 a year" : "$4.99 a month"}.`
                : ""}
        </p>
        <div className="mt-4 flex flex-col gap-2 sm:flex-row">
          {acct?.status !== "comp" && (!acct?.sponsor || acct.ownBilling) && (
            <button
              className="btn btn-secondary sm:!w-auto"
              onClick={async () => {
                setBillErr("");
                const r = await accountPost<{ url?: string }>("billing");
                if (r.url) location.href = r.url;
                else setBillErr(r.error || "Billing is unavailable right now.");
              }}
            >
              Manage plan, payment or cancel
            </button>
          )}
          <button className="btn btn-secondary sm:!w-auto" onClick={logOut}>
            Log out
          </button>
        </div>
        {billErr && <p className="mt-2 text-sm font-bold text-coral-ink">{billErr}</p>}
      </div>

      <h2 className="mt-8 font-display text-xl font-extrabold">Share my progress</h2>
      <ShareProgress group={acct?.sponsor?.active && acct.sponsor.canShare ? acct.sponsor.from : undefined} />

      <h2 className="mt-8 font-display text-xl font-extrabold">You</h2>
      <div className="card mt-3 p-5">
        <label htmlFor="nick" className="label">
          What should Chirp call you?
        </label>
        <div className="flex gap-2">
          <input id="nick" className="field" value={name} maxLength={30} onChange={(e) => { setName(e.target.value); setSaved(false); }} placeholder="A nickname is perfect" />
          <button
            className="btn btn-primary !w-auto"
            onClick={() => {
              setP(updateProfile({ nickname: name.trim().slice(0, 30) || undefined }));
              setSaved(true);
            }}
          >
            Save
          </button>
        </div>
        <p className="mt-1.5 text-xs text-soft">{saved ? "Saved." : "Please don't use your full name."}</p>

        <div className="mt-5 flex items-center gap-3 border-t border-hair pt-5">
          <span className="min-w-0 flex-1">
            <span className="block font-extrabold">Helper tips</span>
            <span className="block text-sm text-soft">Short tips that explain each screen, one at a time.</span>
          </span>
          <Switch on={!!p?.helper} label="Helper tips" onChange={(v) => { setP(updateProfile({ helper: v })); location.reload(); }} />
        </div>

        <div className="mt-5 flex items-center gap-3 border-t border-hair pt-5">
          <span className="min-w-0 flex-1">
            <span className="block font-extrabold">Enjoying Chirp?</span>
            <span className="block text-sm text-soft">A short review helps other people find these skills when they need them too.</span>
            <span className="mt-2.5 flex flex-wrap gap-2">
              <a href={TRUSTPILOT_URL} target="_blank" rel="noopener noreferrer" className="chip border border-hair bg-white px-4 text-sm">
                Trustpilot
              </a>
              <a href={PRODUCT_HUNT_URL} target="_blank" rel="noopener noreferrer" className="chip border border-hair bg-white px-4 text-sm">
                Product Hunt
              </a>
            </span>
          </span>
        </div>
      </div>

      <div className="card mt-4 p-5">
        <p className="font-extrabold">Your data</p>
        <p className="mt-1 text-sm text-soft">Everything Chirp remembers (streaks, bingo, favorites) lives only on this device. Clearing it can&apos;t be undone.</p>
        <button
          className="btn btn-danger mt-4 sm:!w-auto"
          onClick={() => {
            if (window.confirm("Clear everything Chirp saved on this device?")) {
              clearProfile();
              location.href = "/";
            }
          }}
        >
          Clear my data
        </button>
      </div>
    </Shell>
  );
}
