"use client";

import { useEffect } from "react";
import { installTidyText } from "@/lib/tidyText";

/** Runs the short-last-line fixer on every page (owner's writing rule). */
export default function TidyText() {
  useEffect(() => {
    installTidyText();
  }, []);
  return null;
}
