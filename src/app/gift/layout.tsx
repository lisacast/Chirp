import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/gift",
  "Gift Chirp: give someone DBT skills practice",
  "Give someone a friendly guide for stress, big feelings and hard conversations. Gift Chirp helps them practice calming and coping skills all year, in a space that's all their own.",
);

export default function GiftLayout({ children }: { children: React.ReactNode }) {
  return children;
}
