import { pageMeta } from "@/lib/seo";
import JanuaryView from "./JanuaryView";

export const metadata = pageMeta(
  "/mental-wellness-month",
  "Mental Wellness Month: tools for 2027",
  "January is Mental Wellness Month. Try four small skills, one for each week, see the dates worth a kind word, and give yourself or someone you care about tools for 2027.",
);

export default function Page() {
  return <JanuaryView />;
}
