// /llms.txt: plain-text guide to the shop for AI assistants (see lib/llms.ts).
import { buildLlmsTxt } from "@/lib/llms";

export async function GET() {
  return new Response(await buildLlmsTxt(), {
    headers: {
      "content-type": "text/plain; charset=utf-8",
      // Fresh enough for price changes, light on the server.
      "cache-control": "public, max-age=0, s-maxage=3600, stale-while-revalidate=86400",
    },
  });
}
