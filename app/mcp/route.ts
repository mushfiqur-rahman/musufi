// MCP endpoint (Streamable HTTP, stateless, JSON responses). See lib/mcp.ts.
import { handleRpc } from "@/lib/mcp";

const CORS = {
  "access-control-allow-origin": "*",
  "access-control-allow-methods": "POST, GET, OPTIONS",
  "access-control-allow-headers": "content-type, accept, mcp-protocol-version, mcp-session-id",
};

export async function POST(req: Request) {
  if (Number(req.headers.get("content-length") ?? 0) > 64_000) {
    return Response.json({ jsonrpc: "2.0", id: null, error: { code: -32600, message: "Request too large" } }, { status: 413, headers: CORS });
  }
  let body: unknown;
  try {
    body = await req.json();
  } catch {
    return Response.json({ jsonrpc: "2.0", id: null, error: { code: -32700, message: "Parse error" } }, { status: 400, headers: CORS });
  }
  const batch = Array.isArray(body);
  const msgs = ((batch ? body : [body]) as unknown[]).slice(0, 20);
  const replies = (await Promise.all(msgs.map((m) => handleRpc(m && typeof m === "object" ? (m as Parameters<typeof handleRpc>[0]) : {})))).filter((r) => r !== null);
  // Only notifications: accepted, nothing to return.
  if (!replies.length) return new Response(null, { status: 202, headers: CORS });
  return Response.json(batch ? replies : replies[0], { headers: CORS });
}

// No server-to-client stream: this server never sends requests or notifications.
export function GET() {
  return new Response("This MCP server answers POST requests only (Streamable HTTP, JSON responses).", {
    status: 405,
    headers: { ...CORS, allow: "POST, OPTIONS" },
  });
}

export function OPTIONS() {
  return new Response(null, { status: 204, headers: CORS });
}
