import { CARD_HEADERS, serverCard } from "@/lib/mcp-card";

export function GET() {
  return new Response(JSON.stringify([serverCard()], null, 2), { headers: CARD_HEADERS });
}
