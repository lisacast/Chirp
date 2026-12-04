"use client";

import Link from "next/link";
import type { ReactNode } from "react";
import { useMember } from "@/lib/useMember";

/**
 * A link into the members-only app (chat, tools, skill cards...).
 * Members go straight there. Visitors go to /start, which explains Chirp and
 * leads to the free trial, instead of hitting a bare log-in screen.
 */
export default function MemberLink({ href, className, style, children, tag = false }: { href: string; className?: string; style?: React.CSSProperties; children: ReactNode; tag?: boolean }) {
  const member = useMember();
  const open = member === true;
  return (
    <Link href={open ? href : "/start/?from=members"} className={className} style={style}>
      {children}
      {tag && member === false && <span className="ml-1.5 inline-flex rounded-full bg-p-lilac px-2 py-0.5 align-middle text-[0.7rem] font-extrabold text-purple">Members</span>}
    </Link>
  );
}

/** A small "Members" label, shown only to visitors. */
export function MembersChip() {
  const member = useMember();
  if (member !== false) return null;
  return <span className="ml-1.5 inline-flex rounded-full bg-p-lilac px-2 py-0.5 align-middle text-[0.7rem] font-extrabold text-purple">Members</span>;
}
