import type { MetadataRoute } from "next";
import { site } from "@/lib/site";

// robots.txt
// Public pages (home, categories, products, content pages, llms.txt) are open to
// search engines and to AI search / answer crawlers, so the shop can appear in
// Google, Bing, ChatGPT, Perplexity, Claude and Gemini answers (GEO/AEO).
// Private or personal pages are closed: admin, account, login, cart, search
// results and the API.
const PRIVATE = ["/admin", "/account", "/login", "/cart", "/search", "/api/"];

/** Search engines and AI assistants that fetch pages to answer questions or cite sources. */
const ANSWER_BOTS = [
  "Googlebot",
  "Bingbot",
  "Google-Extended", // Gemini / AI Overviews
  "OAI-SearchBot", // ChatGPT search
  "ChatGPT-User",
  "GPTBot",
  "PerplexityBot",
  "Perplexity-User",
  "ClaudeBot",
  "Claude-SearchBot",
  "Claude-User",
  "Applebot",
  "Applebot-Extended",
  "DuckDuckBot",
  "YandexBot",
];

export default function robots(): MetadataRoute.Robots {
  return {
    rules: [
      { userAgent: ANSWER_BOTS, allow: ["/", "/llms.txt"], disallow: PRIVATE },
      { userAgent: "*", allow: "/", disallow: PRIVATE },
    ],
    sitemap: `${site.url}/sitemap.xml`,
    host: site.url,
  };
}
