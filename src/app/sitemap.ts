import type { MetadataRoute } from "next";
import { ARTICLES } from "@/data/articles";
import { GUIDE } from "@/data/guide";
import { SITE_URL } from "@/lib/seo";

export const dynamic = "force-static";

// Program pages end in "/" because the server redirects /campus to /campus/ (list the final address).
// Updated by hand when public pages change, so Google sees honest dates.
const UPDATED = new Date("2026-12-30");

export default function sitemap(): MetadataRoute.Sitemap {
  const page = (path: string, priority: number, changeFrequency: "weekly" | "monthly" | "yearly" = "monthly") => ({
    url: `${SITE_URL}${path}`,
    lastModified: UPDATED,
    changeFrequency,
    priority,
  });
  return [
    page("/", 1, "weekly"),
    page("/learn/", 0.9, "weekly"),
    page("/about/", 0.8),
    page("/faq/", 0.8),
    page("/guide/", 0.7),
    page("/start/", 0.8),
    page("/practice/", 0.7),
    page("/daily/", 0.6),
    page("/mental-wellness-month/", 0.7),
    page("/pro", 0.8),
    page("/plus", 0.7),
    page("/clinicians/", 0.7),
    page("/programs/", 0.7),
    page("/families/", 0.7),
    page("/education/", 0.7),
    page("/frontline/", 0.7),
    page("/work/", 0.7),
    page("/campus/", 0.7),
    page("/join/", 0.7),
    page("/gift/", 0.7),
    page("/groups/", 0.6),
    page("/help/", 0.6),
    page("/newsroom/", 0.5, "weekly"),
    page("/printables/", 0.5, "weekly"),
    ...ARTICLES.map((a) => page(`/learn/${a.slug}/`, a.section === "Skill Guides" ? 0.7 : 0.8)),
    ...GUIDE.map((a) => page(`/guide/${a.slug}/`, 0.5)),
    page("/terms/", 0.2, "yearly"),
    page("/privacy/", 0.2, "yearly"),
  ];
}
