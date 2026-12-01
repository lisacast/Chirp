import HomeView from "@/components/HomeView";
import { pageMeta, SITE_DESCRIPTION } from "@/lib/seo";

export const metadata = pageMeta("/", "Chirp: DBT skills app and coach for big feelings", SITE_DESCRIPTION, {
  title: { absolute: "Chirp: DBT skills app and coach for big feelings" },
});

export default function Home() {
  return <HomeView />;
}
