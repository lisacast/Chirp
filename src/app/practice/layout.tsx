import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/practice",
  "DBT tips and a breathing pacer, free to use",
  "Quick DBT tips for hard moments and every day, plus a guided breathing pacer you can use right now. Free, no account needed.",
);

export default function PracticeLayout({ children }: { children: React.ReactNode }) {
  return children;
}
