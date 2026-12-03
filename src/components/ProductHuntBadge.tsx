// Small "Find us on Product Hunt" badge. Self-hosted image (no third-party
// request, matching the privacy promise of no third-party trackers).
export const PRODUCT_HUNT_URL = "https://www.producthunt.com/products/chirp-7";

export default function ProductHuntBadge({ className = "" }: { className?: string }) {
  return (
    <a
      href={PRODUCT_HUNT_URL}
      target="_blank"
      rel="noopener noreferrer"
      className={`inline-block rounded-[10px] focus-visible:outline-2 focus-visible:outline-offset-2 ${className}`}
    >
      <img src="/badges/product-hunt.svg" alt="Find Chirp on Product Hunt" width={250} height={54} className="h-[54px] w-[250px]" loading="lazy" />
    </a>
  );
}
