"use client";

import { useEffect, useState } from "react";
import { getAccount } from "@/lib/account";

/** true for members with access, false for visitors, null while we ask the server. */
export function useMember(): boolean | null {
  const [member, setMember] = useState<boolean | null>(null);
  useEffect(() => {
    let live = true;
    getAccount().then((a) => live && setMember(a.access));
    return () => {
      live = false;
    };
  }, []);
  return member;
}
