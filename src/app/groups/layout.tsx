import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/groups",
  "Chirp for groups: cover DBT skills practice for your clients",
  "Counselors, DBT programs and community groups can buy Chirp codes for the people they serve. You handle billing, pay only for people who join, and never see anyone's chats.",
);

export default function GroupsLayout({ children }: { children: React.ReactNode }) {
  return children;
}
