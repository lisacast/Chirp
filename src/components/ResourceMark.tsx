// A small, consistent mark for a help line: its logo when we have one,
// otherwise a neutral name badge in Chirp's style.
export default function ResourceMark({ logo, badge }: { logo?: string; badge: string }) {
  return (
    <span className="flex h-12 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-hair bg-white px-1.5 py-1" aria-hidden>
      {logo ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img src={logo} alt="" className="max-h-10 max-w-full object-contain" />
      ) : (
        <span className="text-center text-[0.8rem] font-extrabold uppercase leading-tight tracking-wide text-purple">{badge}</span>
      )}
    </span>
  );
}
