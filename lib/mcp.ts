// A small, read-only MCP server (Model Context Protocol, Streamable HTTP
// transport, JSON responses, no sessions) so AI agents can look up the shop's
// products, prices and policies. Served at /mcp (app/mcp/route.ts) and
// described by the server card at /.well-known/mcp/server-card.json.
// Nothing here writes or reads private data: it only exposes what the public
// pages already show. Server-only.

import { getCatalog } from "./catalog";
import { markdownFor } from "./markdown";
import { MAX_QUERY, searchItems, toSearchItem } from "./search";
import { site, taka } from "./site";

export const MCP_PATH = "/mcp";
export const MCP_VERSION = "1.0.0";
export const MCP_PROTOCOL_VERSIONS = ["2025-06-18", "2025-03-26", "2024-11-05"];
export const MCP_CAPABILITIES = { tools: { listChanged: false } };
export const MCP_SERVER_INFO = { name: "com.musufi/shop", title: `${site.nameLatin} shop (${site.name})`, version: MCP_VERSION };
export const MCP_INSTRUCTIONS =
  `Read-only tools for ${site.nameLatin} (${site.url}), a Bangladeshi bakery and sweet shop (mainly fresh bread and clay-pot yogurt; also sweets, cakes, cookies) ` +
  "with online ordering, home delivery and shop pickup. All food is 100% halal. Text is mostly Bangla; prices are in Bangladeshi taka (BDT). " +
  "Use search_products or list_products to find a product slug, then get_product for prices, origin and delivery. " +
  "Orders are placed by the customer on the website (link in each result); these tools cannot place orders.";

type Tool = {
  name: string;
  title: string;
  description: string;
  inputSchema: { type: "object"; properties: Record<string, unknown>; required?: string[]; additionalProperties: false };
  annotations: { readOnlyHint: true; openWorldHint: false };
};

const ro = { readOnlyHint: true, openWorldHint: false } as const;

export const MCP_TOOLS: Tool[] = [
  {
    name: "search_products",
    title: "Search products",
    description: "Search the shop's products by words in Bangla or English (name, category, origin). Returns names, slugs, starting prices and links.",
    inputSchema: { type: "object", properties: { query: { type: "string", description: "Search words, e.g. 'কেক' or 'rasgulla'" } }, required: ["query"], additionalProperties: false },
    annotations: ro,
  },
  {
    name: "list_products",
    title: "List products",
    description: "List every product (optionally in one category) with its slug, category, sizes and prices in BDT.",
    inputSchema: { type: "object", properties: { category: { type: "string", description: "Category slug from list_categories (optional)" } }, additionalProperties: false },
    annotations: ro,
  },
  {
    name: "get_product",
    title: "Get product details",
    description: "Full details of one product as Markdown: summary, origin, every size and price, delivery charges, facts and FAQ.",
    inputSchema: { type: "object", properties: { slug: { type: "string", description: "Product slug, e.g. from search_products" } }, required: ["slug"], additionalProperties: false },
    annotations: ro,
  },
  {
    name: "list_categories",
    title: "List categories",
    description: "The shop's product categories with slugs, descriptions and where they can be delivered.",
    inputSchema: { type: "object", properties: {}, additionalProperties: false },
    annotations: ro,
  },
  {
    name: "get_store_info",
    title: "Store info and policies",
    description: "About the shop, how to contact it, how to order, delivery charges and times, payment methods, returns and refunds.",
    inputSchema: { type: "object", properties: {}, additionalProperties: false },
    annotations: ro,
  },
];

type ToolResult = { content: { type: "text"; text: string }[]; isError?: boolean };
const text = (t: string, isError = false): ToolResult => ({ content: [{ type: "text", text: t }], ...(isError ? { isError } : {}) });
const str = (v: unknown) => (typeof v === "string" ? v.trim() : "");

async function callTool(name: string, args: Record<string, unknown>): Promise<ToolResult> {
  const catalog = await getCatalog();
  const label = new Map(catalog.categories.map((c) => [c.id, c.label]));
  switch (name) {
    case "search_products": {
      const q = str(args.query).slice(0, MAX_QUERY);
      if (!q) return text("query is required.", true);
      const found = searchItems(catalog.products.map((p) => toSearchItem(p, label.get(p.category) ?? "")), q, 20);
      if (!found.length) return text(`No products match "${q}". Try list_products.`);
      return text(found.map((f) => `- ${f.name} (slug: ${f.slug}, ${f.category}) from ${taka(f.price)} — ${site.url}/products/${f.slug}`).join("\n"));
    }
    case "list_products": {
      const cat = str(args.category);
      const list = catalog.products.filter((p) => !cat || p.category === cat);
      if (!list.length) return text(cat ? `No products in category "${cat}". Use list_categories.` : "No products.", !!cat);
      return text(
        list.map((p) => `- ${p.name} (slug: ${p.slug}, ${label.get(p.category) ?? p.category}): ${p.variants.map((v) => `${v.label} ${taka(v.price)}`).join(", ")} — ${site.url}/products/${p.slug}`).join("\n"),
      );
    }
    case "get_product": {
      const slug = str(args.slug);
      const md = /^[a-z0-9-]{1,80}$/.test(slug) ? await markdownFor(`/products/${slug}`) : null;
      return md ? text(md) : text(`No product with slug "${slug}". Use search_products.`, true);
    }
    case "list_categories":
      return text(
        catalog.categories
          .map((c) => `- ${c.label} (slug: ${c.id}): ${c.blurb}. Delivery: ${c.zones.includes("outside") ? "all of Bangladesh" : "inside Dhaka only"} — ${site.url}/category/${c.id}`)
          .join("\n"),
      );
    case "get_store_info": {
      const parts = await Promise.all(["/about", "/contact", "/terms"].map((p) => markdownFor(p)));
      return text(parts.filter(Boolean).join("\n---\n\n"));
    }
    default:
      throw new RpcError(-32602, `Unknown tool: ${name}`);
  }
}

class RpcError extends Error {
  constructor(public code: number, message: string) {
    super(message);
  }
}

type RpcRequest = { jsonrpc?: string; id?: string | number | null; method?: string; params?: Record<string, unknown> };

/** Handles one JSON-RPC message. Returns null for notifications (no reply). */
export async function handleRpc(msg: RpcRequest): Promise<object | null> {
  const isNotification = msg.id === undefined;
  const id = msg.id ?? null;
  try {
    if (msg.jsonrpc !== "2.0" || typeof msg.method !== "string") throw new RpcError(-32600, "Invalid Request");
    const result = await dispatch(msg.method, msg.params ?? {});
    return isNotification ? null : { jsonrpc: "2.0", id, result };
  } catch (e) {
    if (isNotification) return null;
    const err = e instanceof RpcError ? e : new RpcError(-32603, "Internal error");
    if (!(e instanceof RpcError)) console.error("[mcp]", e);
    return { jsonrpc: "2.0", id, error: { code: err.code, message: err.message } };
  }
}

async function dispatch(method: string, params: Record<string, unknown>): Promise<unknown> {
  switch (method) {
    case "initialize": {
      const asked = str(params.protocolVersion);
      return {
        protocolVersion: MCP_PROTOCOL_VERSIONS.includes(asked) ? asked : MCP_PROTOCOL_VERSIONS[0],
        capabilities: MCP_CAPABILITIES,
        serverInfo: MCP_SERVER_INFO,
        instructions: MCP_INSTRUCTIONS,
      };
    }
    case "ping":
      return {};
    case "tools/list":
      return { tools: MCP_TOOLS };
    case "tools/call": {
      const name = str(params.name);
      const args = params.arguments && typeof params.arguments === "object" ? (params.arguments as Record<string, unknown>) : {};
      return callTool(name, args);
    }
    default:
      if (method.startsWith("notifications/")) return {};
      throw new RpcError(-32601, `Method not found: ${method}`);
  }
}
