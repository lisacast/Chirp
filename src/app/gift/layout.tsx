import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/gift",
  "Gift Chirp: give someone DBT skills practice",
  "Pay for one person's Chirp and they simply use it. Receipts and billing emails come to you, never to them, and you never see their chats. Nothing is charged until they open it.",
);

export default function GiftLayout({ children }: { children: React.ReactNode }) {
  return children;
}
