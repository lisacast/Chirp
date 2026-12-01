import Shell from "@/components/Shell";
import CrisisCard from "@/components/CrisisCard";
import PageHeader from "@/components/PageHeader";
import { ART } from "@/data/art";
import SosFinder from "@/components/SosFinder";
import { moreResources, RECOMMENDED_ORGS } from "@/lib/crisis";

export const metadata = { title: "Get help now · Chirp" };

export default function HelpPage() {
  return (
    <Shell gated={false} width="medium">
      <PageHeader art={ART.help} title="Get help now" kicker="Real people are ready to help, any time, for free." />
      <CrisisCard risk="urgent" />
      <div className="mt-8">
        <SosFinder />
      </div>

      <section className="mt-8" aria-labelledby="more-lines">
        <h2 id="more-lines" className="font-display text-xl font-extrabold">More lines for specific situations</h2>
        <ul className="mt-3 space-y-2">
          {moreResources().map((r) => (
            <li key={r.name}>
              <a href={r.href} className="card flex items-center justify-between gap-3 px-3 py-2 hover:border-coral">
                <span className="flex min-w-0 flex-col items-start gap-1.5 text-sm sm:flex-row sm:items-center sm:gap-3">
                  {r.logo && <img src={r.logo} alt="" className="h-8 w-auto max-w-[96px] shrink-0 object-contain sm:h-10" />}
                  <span>
                    <span className="block font-semibold">{r.name}</span>
                    <span className="block text-muted">{r.detail}</span>
                  </span>
                </span>
                <span className="shrink-0 rounded-full bg-coral-ink px-3 py-1 text-sm font-bold text-white">{r.action}</span>
              </a>
            </li>
          ))}
        </ul>
      </section>

      <section className="mt-8" aria-labelledby="recommends">
        <h2 id="recommends" className="font-display text-xl font-extrabold">Chirp recommends</h2>
        <p className="mt-1 text-sm text-muted">Trusted organizations for learning more and finding ongoing support.</p>
        <ul className="mt-3 grid gap-3 sm:grid-cols-2">
          {RECOMMENDED_ORGS.map((o) => (
            <li key={o.name}>
              <a href={o.href} target="_blank" rel="noreferrer" className="card flex h-full flex-col gap-3 p-4 hover:border-[#d9d6ce]">
                <span className="flex h-10 items-center">
                  {o.logo ? <img src={o.logo} alt={o.name} className="max-h-10 w-auto max-w-full object-contain" /> : <span className="font-display text-lg font-extrabold">{o.name}</span>}
                </span>
                <span className="text-sm">
                  <span className="block font-semibold">{o.name}</span>
                  <span className="block text-muted">{o.detail}</span>
                </span>
              </a>
            </li>
          ))}
        </ul>
      </section>
      <p className="mt-6 text-sm text-muted">
        Outside the US? Find a local helpline at{" "}
        <a className="font-semibold underline" href="https://findahelpline.com" target="_blank" rel="noreferrer">
          findahelpline.com
        </a>
        . Chirp is an educational skills app, not a crisis or medical service. Chirp recommends these organizations but is not affiliated with them.
      </p>
    </Shell>
  );
}
