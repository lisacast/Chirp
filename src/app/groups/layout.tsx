import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/groups",
  "Chirp for groups: cover DBT skills practice for your clients",
  "Counselors, DBT programs and community groups can buy Chirp codes for the people they serve. Pay only for people who join, and chats always stay private.",
);

export default function GroupsLayout({ children }: { children: React.ReactNode }) {
  return children;
}
