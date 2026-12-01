import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/join",
  "Start your free trial of Chirp, the DBT skills app",
  "Try Chirp free for 14 days, then $4.99 a month or $49.99 a year. Practice DBT skills for emotions, stress and relationships with a friendly coach. Cancel anytime.",
);

export default function JoinLayout({ children }: { children: React.ReactNode }) {
  return children;
}
