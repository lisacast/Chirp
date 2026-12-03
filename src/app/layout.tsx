import TidyText from "@/components/TidyText";
import type { Metadata, Viewport } from "next";
import { Baloo_2, Figtree } from "next/font/google";
import "./globals.css";
import "../../public/site-footer.css";
import { RSC_GUARD } from "@/lib/rscGuard";
import { KEYWORDS, ldJson, OG_IMAGE, SITE_DESCRIPTION, SITE_GRAPH, SITE_NAME, SITE_URL } from "@/lib/seo";

const baloo = Baloo_2({ variable: "--font-baloo", subsets: ["latin"], weight: ["600", "700", "800"] });
const figtree = Figtree({ variable: "--font-figtree", subsets: ["latin"], weight: ["400", "500", "600", "700", "800"] });

const HOME_TITLE = "Chirp: DBT skills app and coach for big feelings";

export const metadata: Metadata = {
  metadataBase: new URL(SITE_URL),
  title: { default: HOME_TITLE, template: "%s | Chirp" },
  description: SITE_DESCRIPTION,
  applicationName: SITE_NAME,
  keywords: KEYWORDS,
  authors: [{ name: "Lisa Davis", url: `${SITE_URL}/about/` }],
  creator: "Lisa Davis",
  publisher: "Chirp",
  openGraph: {
    type: "website",
    siteName: SITE_NAME,
    locale: "en_US",
    title: HOME_TITLE,
    description: SITE_DESCRIPTION,
    images: [{ url: OG_IMAGE, width: 1200, height: 630, alt: "Chirp, the DBT skills app" }],
  },
  twitter: { card: "summary_large_image", title: HOME_TITLE, description: SITE_DESCRIPTION, images: [OG_IMAGE] },
  robots: { index: true, follow: true, googleBot: { index: true, follow: true, "max-image-preview": "large", "max-snippet": -1 } },
  manifest: "/manifest.webmanifest",
  icons: { icon: [{ url: "/chirp-icon-v3.ico", sizes: "any" }, { url: "/icon-192.png?v=3", type: "image/png" }], shortcut: "/chirp-icon-v3.ico", apple: "/apple-touch-icon.png?v=3" },
  appleWebApp: { capable: true, title: "Chirp", statusBarStyle: "default" },
};

export const viewport: Viewport = {
  themeColor: "#f7f6f2",
  width: "device-width",
  initialScale: 1,
  viewportFit: "cover",
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="en">
      <head>
        <script dangerouslySetInnerHTML={{ __html: RSC_GUARD }} />
        <link rel="alternate" type="text/plain" href="/llms.txt" title="Chirp for AI assistants" />
        <script type="application/ld+json" dangerouslySetInnerHTML={ldJson(SITE_GRAPH)} />
      </head>
      <body className={`${baloo.variable} ${figtree.variable} antialiased`}>
        {children}
        <TidyText />
      </body>
    </html>
  );
}
