import ResourceMark from "@/components/ResourceMark";
import { CRISIS_RESOURCES, resourcesFor, type CrisisTopic, type RiskLevel } from "@/lib/crisis";

// Shown under Chirp's reply whenever a message is flagged. Urgent shows every
// round-the-clock line plus the ones that fit what the person wrote.
export default function CrisisCard({
  risk,
  topics = [],
  compact = false,
  all = false,
}: {
  risk: RiskLevel;
  topics?: CrisisTopic[];
  compact?: boolean;
  /** Show every help line (the Help page), with no "more" link. */
  all?: boolean;
}) {
  if (risk === "none") return null;
  const urgent = risk === "urgent";
  const list = all ? CRISIS_RESOURCES : resourcesFor(risk, topics);

  return (
    <div
      role="alert"
      className={`rounded-2xl border-2 bg-white p-4 ${urgent ? "border-coral" : "border-[#ffc2d1]"}`}
    >
      <p className="font-bold text-brick">
        {urgent ? "Please reach out to a real person right now." : "Want to talk to a real person?"}
      </p>
      <p className="mt-1 text-sm">
        {urgent
          ? "You don't have to go through this alone. These lines are free, confidential and open 24/7. If you're in danger, call 911. Tell a trusted adult or friend nearby too."
          : "These free, confidential lines are always open if things feel like too much."}
      </p>
      <ul className="mt-3 space-y-2">
        {list.map((r) => (
          <li key={r.name}>
            <a
              href={r.href}
              className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3 rounded-xl border border-hair bg-page px-3 py-2 hover:border-coral"
            >
              <span className="flex min-w-0 items-center gap-3 text-sm">
                <ResourceMark logo={r.logo} badge={r.badge} />
                <span>
                <span className="block font-semibold">{r.name}</span>
                <span className="block text-muted">{r.detail}</span>
                </span>
              </span>
              <span className="ml-[108px] shrink-0 self-start rounded-full bg-coral-ink px-3 py-1 text-sm font-bold text-white sm:ml-0 sm:self-auto">
                {r.action}
              </span>
            </a>
          </li>
        ))}
      </ul>
      {!all && (compact || urgent) && (
        <a href="/help" className="mt-3 block text-sm font-semibold text-oxford underline">
          More places to get help
        </a>
      )}
    </div>
  );
}
