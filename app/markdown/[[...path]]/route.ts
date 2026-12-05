// Markdown views of public pages. proxy.ts rewrites a page request here when the
// client sends `Accept: text/markdown`; the URL the agent sees is unchanged.
import { markdownFor } from "@/lib/markdown";
import { site } from "@/lib/site";

export async function GET(_req: Request, { params }: { params: Promise<{ path?: string[] }> }) {
  const { path = [] } = await params;
  const pagePath = "/" + path.map(encodeURIComponent).join("/");
  const md = await markdownFor(pagePath);
  const headers = {
    "content-type": "text/markdown; charset=utf-8",
    vary: "Accept",
    link: `<${site.url}${pagePath === "/" ? "" : pagePath}>; rel="canonical"`,
  };
  if (md === null) return new Response("# Not found\n", { status: 404, headers });
  // Rough size hint for agents budgeting context (about 4 characters per token).
  return new Response(md, {
    headers: { ...headers, "x-markdown-tokens": String(Math.ceil(md.length / 4)), "cache-control": "public, max-age=0, s-maxage=300, stale-while-revalidate=3600" },
  });
}
