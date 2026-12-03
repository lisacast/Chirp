import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/redeem",
  "Open your Chirp gift or group code",
  "Got a Chirp code from someone who cares, or from your counselor or program? Enter it here to make your account. It's already paid for, so there's nothing to pay.",
);

export default function RedeemLayout({ children }: { children: React.ReactNode }) {
  return children;
}
