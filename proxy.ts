// Content negotiation for AI agents: a public page requested with
// `Accept: text/markdown` (preferred over text/html) is answered with its
// Markdown version (app/markdown/[[...path]]/route.ts). Browsers never send
// that, so they get the normal HTML page. The Markdown response carries
// `Vary: Accept` so shared caches keep it apart from the HTML.
import { NextResponse, type NextRequest } from "next/server";

/** q-value the Accept header gives a media type (0 when absent). */
function quality(accept: string, type: string): number {
  let best = 0;
  for (const part of accept.split(",")) {
    const [media, ...params] = part.trim().toLowerCase().split(";").map((s) => s.trim());
    if (media !== type) continue;
    const q = params.find((p) => p.startsWith("q="));
    best = Math.max(best, q ? Number(q.slice(2)) || 0 : 1);
  }
  return best;
}

export function wantsMarkdown(accept: string | null): boolean {
  if (!accept) return false;
  const md = quality(accept, "text/markdown");
  return md > 0 && md >= quality(accept, "text/html");
}

export function proxy(request: NextRequest) {
  if (request.method === "GET" || request.method === "HEAD") {
    if (wantsMarkdown(request.headers.get("accept"))) {
      const url = request.nextUrl.clone();
      url.pathname = `/markdown${url.pathname === "/" ? "" : url.pathname}`;
      return NextResponse.rewrite(url);
    }
  }
  return NextResponse.next();
}

export const config = {
  matcher: ["/", "/about", "/contact", "/terms", "/products/:slug", "/category/:slug", "/p/:slug"],
};
