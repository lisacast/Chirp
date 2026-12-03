import type { NextConfig } from "next";

// Static export for SiteGround: `next build` writes plain HTML/JS/CSS to /out.
// The chat backend is public/api/chat.php (PHP runs on SiteGround).
const nextConfig: NextConfig = {
  output: "export",
  trailingSlash: true,
  images: { unoptimized: true },
  // Product Hunt badge deploy (2026-12-03): new chunks live in /_next-ph so the
  // live /_next folder is never overwritten by a partial upload.
  assetPrefix: process.env.CHIRP_ASSET_PREFIX || undefined,
};

export default nextConfig;
