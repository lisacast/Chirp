"use client";

import { CheckIcon } from "./Icons";

export type Plan = "monthly" | "yearly";

export const PLANS: { id: Plan; name: string; price: string; per: string; note: string; badge?: string }[] = [
  { id: "monthly", name: "Monthly", price: "$4.99", per: "/month", note: "Billed monthly after your trial" },
  { id: "yearly", name: "Yearly", price: "$49.99", per: "/year", note: "About $4.17 a month", badge: "Save 16%" },
];

export default function PlanPicker({ value, onChange }: { value: Plan; onChange: (p: Plan) => void }) {
  return (
    <div className="grid grid-cols-2 gap-3" role="radiogroup" aria-label="Choose a plan">
      {PLANS.map((p) => {
        const on = p.id === value;
        return (
          <button
            key={p.id}
            type="button"
            role="radio"
            aria-checked={on}
            onClick={() => onChange(p.id)}
            className={`relative flex flex-col rounded-[18px] border-2 p-4 text-left ${on ? "border-purple bg-p-lilac" : "border-hair bg-white"}`}
          >
            {p.badge && <span className="chip absolute -top-3 right-3 bg-yellow">{p.badge}</span>}
            <span className="flex items-center justify-between">
              <span className={`font-extrabold ${on ? "text-purple" : ""}`}>{p.name}</span>
              <span className={`flex h-6 w-6 items-center justify-center rounded-full ${on ? "bg-purple text-white" : "border border-hair"}`}>
                {on && <CheckIcon className="h-4 w-4" />}
              </span>
            </span>
            <span className="mt-1">
              <span className="font-display text-2xl font-extrabold">{p.price}</span>
              <span className="text-sm text-soft">{p.per}</span>
            </span>
            <span className="text-xs text-soft">{p.note}</span>
          </button>
        );
      })}
    </div>
  );
}
