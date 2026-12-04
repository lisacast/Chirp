// Small review badges (Product Hunt + Trustpilot). Self-hosted images and plain
// links: no third-party scripts or requests until someone clicks, matching the
// privacy promise of no third-party trackers.
export const PRODUCT_HUNT_URL = "https://www.producthunt.com/products/chirp-7";
export const TRUSTPILOT_URL = "https://www.trustpilot.com/evaluate/playchirp.com";

const link = "inline-block rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2";

export default function ProductHuntBadge({ className = "" }: { className?: string }) {
  return (
    <div className={`flex flex-wrap items-center justify-center gap-3 ${className}`}>
      <a href={PRODUCT_HUNT_URL} target="_blank" rel="noopener noreferrer" className={link}>
        <img src="/badges/product-hunt-neutral.svg" alt="Find Chirp on Product Hunt" width={206} height={54} className="h-[40px] w-auto sm:h-[46px]" loading="lazy" />
      </a>
      <a href={TRUSTPILOT_URL} target="_blank" rel="noopener noreferrer" className={link}>
        <img src="/badges/trustpilot.svg" alt="Review Chirp on Trustpilot" width={196} height={54} className="h-[40px] w-auto sm:h-[46px]" loading="lazy" />
      </a>
    </div>
  );
}
