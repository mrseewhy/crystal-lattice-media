import { publicPagesPlugin } from "./scripts/public-pages.ts";
import { existsSync } from "node:fs";
import react, { reactCompilerPreset } from "@vitejs/plugin-react";
import babel from "@rolldown/plugin-babel";
import { defineConfig, loadEnv } from "vite";
import tailwindcss from "@tailwindcss/vite";

// https://vite.dev/config/

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");

  return {
    plugins: [
      publicPagesPlugin(),
      react(),
      babel({ presets: [reactCompilerPreset()] }),
      tailwindcss(),
    ],
    server: {
      headers: {
        "Referrer-Policy": "no-referrer",
        "X-Content-Type-Options": "nosniff",
        "X-Frame-Options": "DENY",
      },
      proxy: {
        "^/uploads/[a-f0-9]{32}\\.(jpg|png|gif|webp)(\\?|$)": {
          target: env.PHP_API_URL,
          changeOrigin: true,
          bypass: (req) => {
            const path = req.url!.split("?")[0];
            return existsSync("public" + path) ? req.url : undefined;
          },
          rewrite: (path) => path.replace("/uploads/", "/api/media/file/"),
        },
        "/robots.txt": {
          target: env.PHP_API_URL,
          changeOrigin: true,
          rewrite: () => "/api/seo/robots",
        },
        "^/sitemap.*\\.xml": {
          target: env.PHP_API_URL,
          changeOrigin: true,
          rewrite: (path) =>
            "/api/seo/sitemap?path=" + encodeURIComponent(path.split("?")[0]),
        },
        "/api": {
          target: env.PHP_API_URL,
          changeOrigin: true,
        },
      },
    },
  };
});
