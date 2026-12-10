// The shop's read-only tool definitions, shared by the MCP server (lib/mcp.ts,
// served at /mcp) and the in-browser WebMCP tools (components/webmcp.tsx).
// Plain data, no imports: safe in client components.

export type Tool = {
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
    inputSchema: { type: "object", properties: { query: { type: "string", description: "Search words, e.g. 'পাউরুটি' or 'mishti doi'" } }, required: ["query"], additionalProperties: false },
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
