import Link from "next/link";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";

export const metadata = { title: "Page not found", robots: { index: false } };

export default function NotFound() {
  const links = [
    ["/", "Chirp home", "What Chirp is, pricing and a sample chat"],
    ["/learn/", "Free DBT skill guides", "Plain-language guides to every skill"],
    ["/help/", "Get help now", "Free crisis lines, open 24/7"],
    ["/login/", "Log in", "Members pick up where they left off"],
  ];
  return (
    <Shell gated={false} hideNav>
      <div className="mx-auto w-full max-w-lg text-center">
        <Mascot size={96} className="mx-auto" />
        <h1 className="mt-3 text-[2rem] leading-tight">This page flew away</h1>
        <p className="mt-2 text-soft">The link may be old or mistyped. Here are the most popular places to go next.</p>
        <ul className="mt-6 space-y-2 text-left">
          {links.map(([href, t, d]) => (
            <li key={href}>
              <Link href={href} className="card flex items-center gap-3 p-4 hover:border-[#d9d6ce]">
                <span className="flex-1">
                  <span className="block font-extrabold">{t}</span>
                  <span className="block text-sm text-soft">{d}</span>
                </span>
                <span aria-hidden className="text-purple">→</span>
              </Link>
            </li>
          ))}
        </ul>
      </div>
    </Shell>
  );
}
