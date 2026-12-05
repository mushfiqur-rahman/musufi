// robots.txt
// Written by hand (not app/robots.ts) so it can carry Content Signals
// (https://contentsignals.org): how the content may be used once fetched.
//   search=yes    – may be indexed and shown in search results (with links)
//   ai-input=yes  – may be used to answer a question in an AI assistant (RAG, grounding)
//   ai-train=no   – may not be used to train or fine-tune AI models
//
// Public pages (home, categories, products, content pages, llms.txt) are open to
// search engines and to AI search / answer crawlers, so the shop can appear in
// Google, Bing, ChatGPT, Perplexity, Claude and Gemini answers (GEO/AEO).
// Private or personal pages are closed: admin, account, login, cart, search
// results and the API.
import { site } from "@/lib/site";

const CONTENT_SIGNAL = "search=yes, ai-input=yes, ai-train=no";

const PRIVATE = ["/admin", "/account", "/login", "/cart", "/search", "/api/", "/markdown"];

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

function group(agents: string[], allow: string[]): string {
  return [
    ...agents.map((a) => `User-agent: ${a}`),
    `Content-Signal: ${CONTENT_SIGNAL}`,
    ...allow.map((p) => `Allow: ${p}`),
    ...PRIVATE.map((p) => `Disallow: ${p}`),
  ].join("\n");
}

export function GET() {
  const body = [
    "# Content Signals: https://contentsignals.org",
    `# ${CONTENT_SIGNAL}`,
    "",
    group(ANSWER_BOTS, ["/", "/llms.txt"]),
    "",
    group(["*"], ["/"]),
    "",
    `Host: ${site.url}`,
    `Sitemap: ${site.url}/sitemap.xml`,
    "",
  ].join("\n");
  return new Response(body, {
    headers: { "content-type": "text/plain; charset=utf-8", "cache-control": "public, max-age=3600" },
  });
}
