import StartView from "./StartView";
import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/start",
  "How Chirp works: practice DBT skills in four quick steps",
  "New to Chirp? See how the DBT skills app works: tell Chirp what's going on, practice a skill that fits, stay private, and try it all free for 14 days.",
);

export default function StartPage() {
  return <StartView />;
}
