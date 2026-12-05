import path from "node:path";
import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Every screen except the landing page is per-user and rendered at request time, so
  // Cache Components would add Suspense ceremony for no benefit. Revisit if public pages grow.
  turbopack: {
    // This app lives in a subfolder of a larger repo (Vercel Root Directory = frontend).
    // Pinning the root stops Next from picking up a lockfile / postcss config from the repo root.
    root: path.join(__dirname),
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
