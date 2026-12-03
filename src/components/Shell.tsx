"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import { glueLastWords } from "@/lib/noWidows";
import {
  BookIcon,
  CardsIcon,
  ChatIcon,
  CloseIcon,
  ExitIcon,
  HomeIcon,
  LeafIcon,
  LifebuoyIcon,
  MenuIcon,
  SettingsIcon,
  StarIcon,
  WindIcon,
} from "./Icons";
import Mascot from "./Mascot";
import Helper from "./Helper";
import { hasAgreed, loadProfile, streak, TERMS_VERSION, updateProfile, type Profile } from "@/lib/profile";
import { getAccount } from "@/lib/account";
import { isOn } from "@/lib/features";
import { bingoState } from "@/data/bingo";
import { trackPage } from "@/lib/track";
import { startActiveTime } from "@/lib/share"; // clients

interface ShellProps {
  children: React.ReactNode;
  /** Require the age check and terms agreement before showing the page. */
  gated?: boolean;
  /** Fill the viewport height (used by chat). */
  fill?: boolean;
  /** Hide the app navigation (welcome and age-check screens). */
  hideNav?: boolean;
  /** Content width inside the main panel. */
  width?: "narrow" | "medium" | "wide";
  /** Right column (300px on wide screens, moves below under 1150px). */
  aside?: React.ReactNode;
}

type NavItem = { href: string; label: string; Icon: (p: { className?: string }) => React.ReactNode; feature?: string };

const NAV: NavItem[] = [
  { href: "/lobby", label: "Today", Icon: HomeIcon },
  { href: "/chat", label: "Ask Chirp", Icon: ChatIcon },
  { href: "/tools", label: "Tools", Icon: WindIcon },
  { href: "/skills", label: "Skills", Icon: CardsIcon },
  { href: "/learn", label: "Learn", Icon: BookIcon, feature: "learn" },
  { href: "/meditate", label: "Meditate", Icon: LeafIcon, feature: "meditate" },
  { href: "/progress", label: "Progress", Icon: StarIcon, feature: "progress" },
];

const TABS = ["/lobby", "/tools", "/chat", "/skills"];

const WIDTHS = { narrow: "max-w-2xl", medium: "max-w-4xl", wide: "max-w-none" };

// Quick exit: clears this visit's chat and leaves the site, for privacy.
function quickExit() {
  try {
    sessionStorage.clear();
  } catch {}
  window.location.replace("https://www.google.com");
}

function Wordmark({ size = 34 }: { size?: number }) {
  return (
    <span className="flex items-center gap-1.5">
      <Mascot size={size} />
      <span className="font-display text-[1.65rem] font-extrabold leading-none tracking-tight">Chirp</span>
    </span>
  );
}

export default function Shell({ children, gated = true, fill = false, hideNav = false, width = "narrow", aside }: ShellProps) {
  const router = useRouter();
  const path = usePathname();
  const [ready, setReady] = useState(!gated);
  const [profile, setProfile] = useState<Profile | null>(null);
  const [menu, setMenu] = useState(false);

  const [member, setMember] = useState(false);

  useEffect(() => {
    const p = loadProfile();
    setProfile(p);
    let live = true;
    getAccount().then((a) => {
      if (!live) return;
      setMember(a.access);
      if (!gated) return;
      if (!a.access) router.replace(a.signedIn ? "/login/?renew=1" : "/login/");
      else {
        if (!hasAgreed(p)) updateProfile({ agreedAt: new Date().toISOString(), termsVersion: TERMS_VERSION });
        setReady(true);
      }
    });
    return () => {
      live = false;
    };
  }, [gated, router]);

  useEffect(() => {
    if (member) startActiveTime(); // clients: only counts while the member shares progress
  }, [member]);

  useEffect(() => {
    trackPage(path);
    setMenu(false);
  }, [path]);

  useEffect(() => {
    if (!ready) return;
    let t: ReturnType<typeof setTimeout> | undefined;
    const run = () => {
      clearTimeout(t);
      t = setTimeout(() => glueLastWords(), 120);
    };
    run();
    const main = document.getElementById("main");
    const mo = main ? new MutationObserver(run) : null;
    mo?.observe(main!, { childList: true, subtree: true });
    return () => {
      clearTimeout(t);
      mo?.disconnect();
    };
  }, [ready, path]);

  const signedIn = member;
  const showNav = !hideNav && signedIn;
  const nav = NAV.filter((n) => !n.feature || isOn(profile, n.feature));
  const active = (href: string) => path === href || path === `${href}/` || (href !== "/lobby" && path.startsWith(`${href}/`));
  const days = profile ? streak(profile) : 0;
  const bingo = profile ? bingoState(profile.practiced).count : 0;

  // ----- Signed-out pages (welcome, age check, legal) -----
  if (!showNav)
    return (
      <div className="flex min-h-dvh w-full flex-col bg-page print:bg-white">
        <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-full focus:bg-yellow focus:px-4 focus:py-2 focus:font-bold">
          Skip to content
        </a>
        <header className="print:hidden">
          <div className="mx-auto flex h-16 w-full max-w-[1100px] items-center gap-3 px-4">
            <Link href="/" aria-label="Chirp home">
              <Wordmark />
            </Link>
            <div className="ml-auto flex items-center gap-2">
              <Link href={member ? "/lobby/" : "/login/"} className="flex h-10 items-center rounded-full border border-hair bg-white px-4 text-sm font-extrabold">
                {member ? "Open Chirp" : "Log in"}
              </Link>
              <Link href="/help" className="flex h-10 items-center gap-1.5 rounded-full border border-[#ffc2d1] bg-white px-3.5 text-sm font-extrabold text-coral-ink">
                <LifebuoyIcon className="h-5 w-5" /> Help now
              </Link>
            </div>
          </div>
        </header>
        <main id="main" className={`mx-auto flex w-full flex-1 flex-col px-4 pb-10 pt-2 ${width === "wide" ? "max-w-[1100px]" : "max-w-2xl"}`}>
          {ready ? children : null}
        </main>
        <Footer />
      </div>
    );

  // ----- App layout -----
  const navLink = (n: NavItem, compact = false) => {
    const on = active(n.href);
    const ask = n.href === "/chat";
    return (
      <Link
        key={n.href}
        href={n.href}
        aria-current={on ? "page" : undefined}
        className={`flex items-center gap-3 rounded-xl px-3 font-bold ${compact ? "min-h-12 border" : "h-11"} ${
          on ? "border-transparent bg-p-lilac text-purple" : compact ? "border-hair bg-white text-ink" : ask ? "text-ink hover:bg-p-yellow" : "text-ink hover:bg-page"
        }`}
      >
        <span className={ask && !on ? "flex h-7 w-7 items-center justify-center rounded-full bg-yellow" : "flex h-7 w-7 items-center justify-center"}>
          <n.Icon className="h-5 w-5" />
        </span>
        {n.label}
      </Link>
    );
  };

  return (
    <div className={`w-full bg-page print:bg-white ${fill ? "h-dvh overflow-hidden" : "min-h-dvh"}`}>
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded-full focus:bg-yellow focus:px-4 focus:py-2 focus:font-bold">
        Skip to content
      </a>

      {/* Phone top bar */}
      <header className="print:hidden sticky top-0 z-40 border-b border-hair bg-white pt-[env(safe-area-inset-top)] md:hidden">
        <div className="flex h-14 items-center gap-2 px-4">
          <Link href="/lobby" aria-label="Chirp home">
            <Wordmark size={30} />
          </Link>
          <div className="ml-auto flex items-center gap-1.5">
            <Link href="/help" data-help="help-now" className="flex h-10 items-center gap-1.5 rounded-full border border-[#ffc2d1] px-3 text-sm font-extrabold text-coral-ink">
              <LifebuoyIcon className="h-5 w-5" /> Help
            </Link>
            <button onClick={quickExit} data-help="exit" aria-label="Quick exit" title="Quick exit: leave this site fast" className="flex h-10 w-10 items-center justify-center rounded-full border border-hair">
              <ExitIcon className="h-5 w-5" />
            </button>
          </div>
        </div>
      </header>

      <div className={`mx-auto flex w-full max-w-[1440px] gap-4 md:p-4 ${fill ? "h-[calc(100dvh-3.5rem)] md:h-dvh" : ""}`}>
        {/* Side menu (820px and up) */}
        <aside className="print:hidden sticky top-4 hidden h-[calc(100dvh-2rem)] w-[230px] shrink-0 flex-col md:flex">
          <Link href="/lobby" aria-label="Chirp home" className="px-2 pb-4 pt-1">
            <Wordmark />
          </Link>
          <Link href="/progress" className="card flex flex-col gap-2 p-3 hover:border-[#d9d6ce]">
            <span className="flex items-center gap-2.5">
              <span className="flex h-11 w-11 items-center justify-center rounded-full bg-p-lilac">
                <Mascot size={34} />
              </span>
              <span className="min-w-0">
                <span className="block truncate font-extrabold leading-tight">{profile?.nickname || "Friend"}</span>
                <span className="block text-xs font-semibold text-soft">
                  {days > 0 ? `${days}-day streak 🔥` : "Start a streak today"}
                </span>
              </span>
            </span>
            <span className="flex items-center gap-2">
              <span className="bar flex-1" role="progressbar" aria-label="Skills bingo" aria-valuemin={0} aria-valuemax={25} aria-valuenow={bingo}>
                <span style={{ width: `${(bingo / 25) * 100}%` }} />
              </span>
              <span className="text-[11px] font-bold text-soft">{bingo}/25</span>
            </span>
          </Link>
          <nav aria-label="Main" data-help="nav" className="mt-4 flex flex-col gap-1">
            {nav.map((n) => navLink(n))}
          </nav>
          <div className="mt-auto flex flex-col gap-1 pt-4">
            <Link href="/help" data-help="help-now-desk" aria-current={active("/help") ? "page" : undefined} className={`flex h-11 items-center gap-3 rounded-xl px-3 font-bold ${active("/help") ? "bg-p-blush" : "hover:bg-p-blush"} text-coral-ink`}>
              <span className="flex h-7 w-7 items-center justify-center"><LifebuoyIcon className="h-5 w-5" /></span>
              Get help now
            </Link>
            <Link href="/settings" aria-current={active("/settings") ? "page" : undefined} className={`flex h-11 items-center gap-3 rounded-xl px-3 font-bold ${active("/settings") ? "bg-p-lilac text-purple" : "hover:bg-page"}`}>
              <span className="flex h-7 w-7 items-center justify-center"><SettingsIcon className="h-5 w-5" /></span>
              All features
            </Link>
            <button onClick={quickExit} data-help="exit-desk" className="flex h-11 items-center gap-3 rounded-xl px-3 text-left font-bold hover:bg-page">
              <span className="flex h-7 w-7 items-center justify-center"><ExitIcon className="h-5 w-5" /></span>
              Quick exit
            </button>
          </div>
        </aside>

        {/* Main + right column */}
        <div className={`flex min-w-0 flex-1 flex-col ${fill ? "min-h-0" : ""}`}>
          <div className={`flex min-w-0 flex-1 flex-col gap-4 wide:flex-row ${fill ? "min-h-0" : ""}`}>
            <main
              id="main"
              className={`min-w-0 flex-1 px-4 pt-4 md:rounded-[26px] md:border md:border-hair md:bg-white md:p-6 lg:p-8 print:border-0 print:p-0 ${
                fill ? "flex min-h-0 flex-col !pb-0 md:!pb-4" : "pb-6"
              }`}
            >
              <div className={`mx-auto w-full ${fill ? "flex min-h-0 max-w-3xl flex-1 flex-col" : WIDTHS[width]}`}>{ready ? children : null}</div>
            </main>
            {aside && ready && <div className={`print:hidden w-full shrink-0 flex-col gap-4 px-4 md:px-0 wide:w-[300px] ${fill ? "hidden wide:flex wide:overflow-y-auto" : "flex"}`}>{aside}</div>}
          </div>
          {!fill && <Footer app />}
        </div>
      </div>

      {/* Phone tab bar */}
      {!fill && (
        <>
          <div className="h-24 md:hidden" aria-hidden />
          <nav aria-label="Tabs" className="print:hidden fixed inset-x-0 bottom-0 z-40 border-t border-hair bg-white pb-[env(safe-area-inset-bottom)] md:hidden">
            <ul className="mx-auto grid h-16 max-w-lg grid-cols-5 items-center px-1">
              {TABS.map((href) => {
                const n = NAV.find((x) => x.href === href)!;
                const on = active(href);
                if (href === "/chat")
                  return (
                    <li key={href} className="flex justify-center">
                      <Link href="/chat" data-help="ask-tab" aria-current={on ? "page" : undefined} className="flex flex-col items-center gap-0.5 text-[0.7rem] font-extrabold">
                        <span className="flex h-11 w-11 items-center justify-center rounded-full bg-yellow">
                          <Mascot size={30} />
                        </span>
                        Ask
                      </Link>
                    </li>
                  );
                return (
                  <li key={href} className="flex justify-center">
                    <Link href={href} aria-current={on ? "page" : undefined} className={`flex h-12 w-16 flex-col items-center justify-center gap-0.5 rounded-xl text-[0.7rem] font-bold ${on ? "bg-p-lilac text-purple" : "text-soft"}`}>
                      <n.Icon className="h-5 w-5" />
                      {n.label}
                    </Link>
                  </li>
                );
              })}
              <li className="flex justify-center">
                <button onClick={() => setMenu(true)} data-help="menu" aria-expanded={menu} className={`flex h-12 w-16 flex-col items-center justify-center gap-0.5 rounded-xl text-[0.7rem] font-bold ${menu ? "bg-p-lilac text-purple" : "text-soft"}`}>
                  <MenuIcon className="h-5 w-5" />
                  Menu
                </button>
              </li>
            </ul>
          </nav>
        </>
      )}

      {/* Phone menu: two-column button grid */}
      {menu && (
        <div className="fixed inset-0 z-[60] flex flex-col justify-end bg-ink/40 md:hidden" onClick={() => setMenu(false)}>
          <div role="dialog" aria-modal="true" aria-label="Menu" className="rounded-t-[26px] bg-page p-4 pb-[max(env(safe-area-inset-bottom),1rem)]" onClick={(e) => e.stopPropagation()}>
            <div className="mb-3 flex items-center justify-between">
              <p className="font-display text-2xl font-extrabold">Menu</p>
              <button onClick={() => setMenu(false)} aria-label="Close menu" className="flex h-10 w-10 items-center justify-center rounded-full border border-hair bg-white">
                <CloseIcon className="h-5 w-5" />
              </button>
            </div>
            <div className="grid grid-cols-2 gap-2">
              {nav.map((n) => navLink(n, true))}
              <Link href="/help" className="flex min-h-12 items-center gap-3 rounded-xl border border-[#ffc2d1] bg-white px-3 font-bold text-coral-ink">
                <span className="flex h-7 w-7 items-center justify-center"><LifebuoyIcon className="h-5 w-5" /></span>
                Get help
              </Link>
              <Link href="/settings" className="flex min-h-12 items-center gap-3 rounded-xl border border-hair bg-white px-3 font-bold">
                <span className="flex h-7 w-7 items-center justify-center"><SettingsIcon className="h-5 w-5" /></span>
                All features
              </Link>
            </div>
          </div>
        </div>
      )}

      {ready && <Helper path={path} lifted={!fill} />}
    </div>
  );
}

function Footer({ app = false }: { app?: boolean }) {
  return (
    <footer className={`print:hidden ${app ? "px-4 pt-4 md:px-1" : "border-t border-hair bg-white"}`}>
      <div className={`mx-auto w-full ${app ? "" : "max-w-[1100px] px-4 py-6"}`}>
        <div className="flex flex-wrap items-center justify-center gap-3 rounded-2xl border border-[#ffc2d1] bg-p-blush px-4 py-3 text-center">
          <p className="text-sm font-bold">
            In crisis? Call or text <a href="tel:988" className="text-coral-ink underline">988</a>
            <span className="hidden sm:inline">, or call 911 in an emergency</span>.
          </p>
          <Link href="/help" className="chip h-9 bg-white px-4 text-sm text-coral-ink">
            Get help
          </Link>
        </div>
        <nav aria-label="Footer" className="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-2 px-1 text-center text-sm font-semibold text-soft">
          {[
            ["/about", "About"],
            ["/guide", "User guide"],
            ["/faq", "FAQ"],
            ["/practice", "Tips"],
            ["/terms", "Terms of Use"],
            ["/privacy", "Privacy Policy"],
          ].map(([href, label]) => (
            <Link key={href} href={href} className="hover:text-ink hover:underline">
              {label}
            </Link>
          ))}
          <span className="w-full text-xs">
            <span className="font-bold text-ink">Chirp</span> · Ages 13+ · An educational skills app, not a medical service. © {new Date().getFullYear()} NewPath.
          </span>
        </nav>
      </div>
    </footer>
  );
}
