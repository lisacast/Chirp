import { THEMES, type ThemeKey } from "@/data/art";

// Page header: rounded pastel icon tile, bold title and one quiet status line.
export default function PageHeader({
  kicker,
  title,
  dek,
  art = "today",
  icon,
  children,
}: {
  /** Quiet status line under the title. */
  kicker?: React.ReactNode;
  title: React.ReactNode;
  dek?: React.ReactNode;
  art?: ThemeKey;
  /** Emoji for the icon tile (defaults to the section's emoji). */
  icon?: React.ReactNode;
  children?: React.ReactNode;
}) {
  const t = THEMES[art];
  return (
    <header className="mb-6">
      <div className="flex items-center gap-3.5">
        <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-[18px] text-[1.9rem] leading-none" style={{ background: t.tint }} aria-hidden>
          {icon ?? t.emoji}
        </span>
        <div className="min-w-0">
          <h1 className="font-display text-[1.65rem] font-extrabold leading-[1.1] sm:text-[1.9rem]">{title}</h1>
          {kicker && <p className="mt-0.5 text-sm font-semibold text-soft">{kicker}</p>}
        </div>
      </div>
      {dek && <p className="mt-3 max-w-2xl text-base text-soft">{dek}</p>}
      {children}
    </header>
  );
}

/** Section header: a 40px pastel icon tile beside the heading, optional link on the right. */
export function SectionHeader({
  icon,
  tint = "#F1EAFF",
  title,
  sub,
  action,
  id,
}: {
  icon: React.ReactNode;
  tint?: string;
  title: React.ReactNode;
  sub?: React.ReactNode;
  action?: React.ReactNode;
  id?: string;
}) {
  return (
    <div className="mb-3 flex items-center gap-3">
      <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[14px] text-xl leading-none" style={{ background: tint }} aria-hidden>
        {icon}
      </span>
      <div className="min-w-0 flex-1">
        <h2 id={id} className="font-display text-xl font-extrabold leading-tight">
          {title}
        </h2>
        {sub && <p className="text-sm text-soft">{sub}</p>}
      </div>
      {action}
    </div>
  );
}

/** "See all" style link used beside section headers. */
export function SeeAll({ href, children }: { href: string; children: React.ReactNode }) {
  return (
    <a href={href} className="flex shrink-0 items-center gap-1 rounded-full px-2 py-1 text-sm font-extrabold text-purple hover:bg-p-lilac">
      {children} <span aria-hidden>›</span>
    </a>
  );
}
