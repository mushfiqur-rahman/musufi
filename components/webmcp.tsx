"use client";

// WebMCP: registers the shop's tools with in-browser AI agents through
// navigator.modelContext.registerTool(), on every page load. Browsers without
// WebMCP skip this silently.
// - The read-only tools (search, products, categories, store info) are the
//   same as the MCP server's (lib/mcp-tools.ts) and are answered by /mcp, so
//   both always agree.
// - Two tools work on this browser's cart: add_to_cart and get_cart.
//   Placing the order stays with the customer (it needs their login and a
//   phone confirmation), so no tool orders or pays.

import { useEffect } from "react";
import { addToCart, CART_MAX_QTY, readCart } from "@/lib/cart";
import { MCP_TOOLS } from "@/lib/mcp-tools";
import type { Art } from "@/lib/products";
import type { DeliveryZone } from "@/lib/site";

/** What the cart tool needs to know about each product (public data only). */
export type WebMcpProduct = {
  slug: string;
  name: string;
  art?: Art;
  image?: string;
  zones: DeliveryZone[];
  variants: { label: string; price: number; stock?: number }[];
};

type Content = { content: { type: "text"; text: string }[]; isError?: boolean };
type ModelContextTool = {
  name: string;
  title?: string;
  description: string;
  inputSchema: object;
  annotations?: { readOnlyHint?: boolean };
  execute: (input: Record<string, unknown>) => Promise<Content>;
};
type ModelContext = {
  registerTool: (tool: ModelContextTool, options?: { signal?: AbortSignal }) => unknown;
  unregisterTool?: (name: string) => void;
};

const text = (t: string, isError = false): Content => ({ content: [{ type: "text", text: t }], ...(isError ? { isError } : {}) });
const taka = (n: number) => `৳${n.toLocaleString("en-IN")}`;

/** Runs one of the shared read-only tools on the site's MCP endpoint. */
async function callMcp(name: string, args: Record<string, unknown>): Promise<Content> {
  try {
    const res = await fetch("/mcp", {
      method: "POST",
      headers: { "content-type": "application/json", accept: "application/json" },
      body: JSON.stringify({ jsonrpc: "2.0", id: 1, method: "tools/call", params: { name, arguments: args ?? {} } }),
    });
    const body = (await res.json()) as { result?: Content; error?: { message: string } };
    if (body.result) return body.result;
    return text(body.error?.message ?? "The shop could not answer right now.", true);
  } catch {
    return text("Could not reach the shop. Check the connection and try again.", true);
  }
}

function cartTools(products: WebMcpProduct[]): ModelContextTool[] {
  return [
    {
      name: "add_to_cart",
      title: "Add to cart",
      description:
        "Add a product to this browser's shopping cart. Give the product slug (from search_products or list_products) and, " +
        "optionally, the size label exactly as listed and a quantity. The customer then reviews the cart at /cart and places the order themselves.",
      inputSchema: {
        type: "object",
        properties: {
          slug: { type: "string", description: "Product slug, e.g. 'milk-bread'" },
          size: { type: "string", description: "Size label as listed, e.g. '১ কেজি হাঁড়ি'. Leave out for the default size." },
          quantity: { type: "integer", minimum: 1, maximum: CART_MAX_QTY, description: "How many (default 1)" },
        },
        required: ["slug"],
        additionalProperties: false,
      },
      execute: async (input) => {
        const slug = typeof input.slug === "string" ? input.slug.trim() : "";
        const p = products.find((x) => x.slug === slug);
        if (!p) return text(`No product with slug "${slug}". Use search_products or list_products to find one.`, true);
        const size = typeof input.size === "string" ? input.size.trim() : "";
        let variant = 0;
        if (size) {
          variant = p.variants.findIndex((v) => v.label === size);
          if (variant < 0) return text(`"${p.name}" has no size "${size}". Sizes: ${p.variants.map((v) => v.label).join(", ")}.`, true);
        }
        const v = p.variants[variant];
        if (v.stock !== undefined && v.stock <= 0) return text(`${p.name} (${v.label}) is sold out.`, true);
        const qty = Math.min(Math.max(1, Math.floor(Number(input.quantity) || 1)), CART_MAX_QTY);
        const ok = addToCart({ slug: p.slug, variant, qty, name: p.name, label: v.label, price: v.price, image: p.image, art: p.art, zones: p.zones });
        if (!ok) return text("The cart is full. Remove something at /cart first.", true);
        return text(`Added ${qty} × ${p.name} (${v.label}, ${taka(v.price)} each) to the cart. The customer can review it and order at ${location.origin}/cart.`);
      },
    },
    {
      name: "get_cart",
      title: "View cart",
      description: "What is in this browser's shopping cart now: each product, size, quantity and price, and the items total in BDT (delivery charge not included).",
      inputSchema: { type: "object", properties: {}, additionalProperties: false },
      annotations: { readOnlyHint: true },
      execute: async () => {
        const lines = readCart();
        if (!lines.length) return text("The cart is empty.");
        const total = lines.reduce((s, l) => s + l.price * l.qty, 0);
        return text(
          lines.map((l) => `- ${l.name} (${l.label}, slug: ${l.slug}) × ${l.qty} = ${taka(l.price * l.qty)}`).join("\n") +
            `\nItems total: ${taka(total)} (delivery extra; free for shop pickup). Order at ${location.origin}/cart.`,
        );
      },
    },
  ];
}

export function WebMcp({ products }: { products: WebMcpProduct[] }) {
  useEffect(() => {
    const mc = (navigator as Navigator & { modelContext?: ModelContext }).modelContext;
    if (!mc || typeof mc.registerTool !== "function") return;
    const tools: ModelContextTool[] = [
      ...MCP_TOOLS.map((t) => ({
        name: t.name,
        title: t.title,
        description: t.description,
        inputSchema: t.inputSchema,
        annotations: { readOnlyHint: true },
        execute: (input: Record<string, unknown>) => callMcp(t.name, input),
      })),
      ...cartTools(products),
    ];
    const abort = new AbortController();
    const handles: unknown[] = [];
    for (const tool of tools) {
      try {
        handles.push(mc.registerTool(tool, { signal: abort.signal }));
      } catch (e) {
        console.warn(`[webmcp] could not register ${tool.name}:`, e);
      }
    }
    return () => {
      // Different WebMCP versions unregister differently; try each way.
      abort.abort();
      for (const h of handles) {
        try { (h as { unregister?: () => void } | undefined)?.unregister?.(); } catch { /* already gone */ }
      }
      for (const tool of tools) {
        try { mc.unregisterTool?.(tool.name); } catch { /* already gone */ }
      }
    };
  }, [products]);
  return null;
}
