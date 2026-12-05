import { pageMeta } from "@/lib/seo";
import Shell from "@/components/Shell";
import CrisisCard from "@/components/CrisisCard";
import PageHeader from "@/components/PageHeader";
import { ART } from "@/data/art";
import SosFinder from "@/components/SosFinder";
import { RECOMMENDED_ORGS } from "@/lib/crisis";

export const metadata = pageMeta(
  "/help",
  "Get help now: crisis lines and support",
  "Free, 24/7 crisis lines and trusted support: call or text 988, text HOME to 741741, or call 911 in an emergency. Plus help lines for teens, LGBTQ+ youth and more.",
);

export default function HelpPage() {
  return (
    <Shell gated={false} width="medium">
      <PageHeader art={ART.help} title="Get help now" kicker="Real people are ready to help, any time, for free." />
      <CrisisCard risk="urgent" all />

      <section className="mt-8" aria-labelledby="recommends">
        <h2 id="recommends" className="font-display text-xl font-extrabold">Chirp recommends</h2>
        <p className="long mt-1 text-sm text-muted">Trusted organizations for learning more, finding a therapist and getting ongoing support.</p>
        <ul className="mt-3 grid gap-3 sm:grid-cols-2">
          {RECOMMENDED_ORGS.map((o) => (
            <li key={o.name}>
              <a href={o.href} target="_blank" rel="noreferrer" className="card flex h-full flex-col gap-2 p-4 hover:border-[#d9d6ce]">
                <span className="flex h-12 items-center">
                  {o.logo ? <img src={o.logo} alt={o.name} className="max-h-12 w-auto max-w-[220px] object-contain" /> : <span className="font-display text-lg font-extrabold">{o.name}</span>}
                </span>
                <span className="block text-sm font-semibold">{o.name}</span>
                <p className="long text-sm text-muted">{o.detail}</p>
              </a>
            </li>
          ))}
        </ul>
        <p className="long mt-4 text-sm text-muted">
          Outside the US? Find a local helpline at{" "}
          <a className="font-semibold underline" href="https://findahelpline.com" target="_blank" rel="noreferrer">
            findahelpline.com
          </a>
          . Chirp is an educational skills app, not a crisis or medical service. Chirp recommends these organizations but is not affiliated with them.
        </p>
      </section>

      <div className="mt-10">
        <SosFinder />
      </div>
    </Shell>
  );
}
