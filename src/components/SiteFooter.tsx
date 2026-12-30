import { CopyrightYear } from "@/components/Offer";
import FOOTER from "../../public/api/footer-links.json";

/**
 * The one site footer. The links live in public/api/footer-links.json, which
 * public/api/site-footer.php reads too, so Next and PHP pages always match.
 *
 * Plain <a> links on purpose: a footer jump is a full page load, so it never
 * depends on two pages coming from the same build (client-side navigation
 * between builds is what showed the raw /login/index.txt text).
 */
/* eslint-disable @next/next/no-html-link-for-pages, @next/next/no-img-element -- plain links on purpose, see above */
export default function SiteFooter({ app = false }: { app?: boolean }) {
  return (
    <footer className={`cf${app ? " cf-app" : ""}`}>
      <div className="cf-in">
        <div className="cf-top">
          <div className="cf-brand">
            <a href="/" className="cf-logo" aria-label="Chirp home">
              <img src="/mascot-128.png" alt="" width={34} height={34} />
              <span>Chirp</span>
            </a>
            <p className="cf-tag">{FOOTER.tagline}</p>
            <a className="cf-mail" href={`mailto:${FOOTER.email}`}>
              {FOOTER.email}
            </a>
          </div>
          {FOOTER.columns.map((c) => (
            <nav key={c.title} className="cf-col" aria-label={c.title}>
              <h2>{c.title}</h2>
              <ul>
                {c.links.map(([href, label]) => (
                  <li key={href}>
                    <a href={href}>{label}</a>
                  </li>
                ))}
              </ul>
            </nav>
          ))}
        </div>
        <div className="cf-crisis">
          <p>
            {FOOTER.crisis.split("988").map((part, i) =>
              i === 0 ? (
                part
              ) : (
                <span key={i}>
                  <a href="tel:988">988</a>
                  {part}
                </span>
              ),
            )}
          </p>
          <a className="cf-help" href="/help/">
            Get help now
          </a>
        </div>
        <div className="cf-bottom">
          <p>
            © <CopyrightYear /> {FOOTER.owner}. All rights reserved.
          </p>
          <p>{FOOTER.legal}</p>
        </div>
      </div>
    </footer>
  );
}
