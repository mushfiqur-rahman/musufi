// Markdown versions of the public pages, served when an agent asks for
// `Accept: text/markdown` (see proxy.ts and app/markdown/[[...path]]/route.ts).
// Same facts as the HTML pages, a fraction of the tokens. Server-only.

import { real } from "./business";
import { findCategory, findProduct, getCatalog, productsInCategory } from "./catalog";
import { publishedPage } from "./content";
import { infoPage, isInfoSlug } from "./info-pages";
import { buildLlmsTxt } from "./llms";
import { site, taka } from "./site";
import { getStoreSettings } from "./store-settings";

const one = (s: string) => s.replace(/\s+/g, " ").trim();
/** Drops "[জেলা]-র"-style placeholders the owner has not filled in yet. */
const clean = (s: string) => one(s.replace(/\[[^\]]*\]-?র?\s*/g, ""));
const abs = (href: string) => (href.startsWith("/") ? `${site.url}${href}` : href);

/** Markdown for a public path, or null if there is no such page. */
export async function markdownFor(path: string): Promise<string | null> {
  const parts = path.split("/").filter(Boolean);
  if (parts.length === 0) return buildLlmsTxt();
  if (parts.length === 1 && isInfoSlug(parts[0])) return infoMarkdown(parts[0]);
  if (parts.length === 2 && parts[0] === "products") return productMarkdown(parts[1]);
  if (parts.length === 2 && parts[0] === "category") return categoryMarkdown(parts[1]);
  if (parts.length === 2 && parts[0] === "p") return contentMarkdown(parts[1]);
  return null;
}

async function infoMarkdown(slug: "about" | "contact" | "terms"): Promise<string> {
  const [settings, { categories }] = await Promise.all([getStoreSettings(), getCatalog()]);
  const p = infoPage(slug, settings, categories);
  const out = [`# ${p.title}`, "", p.description, ""];
  for (const s of p.sections) {
    out.push(`## ${s.heading}`, "");
    for (const t of s.paragraphs ?? []) out.push(t, "");
    if (s.items?.length) {
      for (const it of s.items) out.push(it.href ? `- [${it.text}](${abs(it.href)})` : `- ${it.text}`);
      out.push("");
    }
  }
  out.push(`Source: ${site.url}/${slug}`, "");
  return out.join("\n");
}

async function productMarkdown(slug: string): Promise<string | null> {
  const [catalog, settings] = await Promise.all([getCatalog(), getStoreSettings()]);
  const p = findProduct(catalog, slug);
  if (!p) return null;
  const cat = findCategory(catalog, p.category);
  const { dhaka, outside } = settings.delivery;
  const dhakaOnly = cat ? !cat.zones.includes("outside") : false;
  const out = [`# ${p.name}`, ""];
  if (p.summary) out.push(clean(p.summary), "");
  out.push(`- Category: ${cat ? `[${cat.label}](${site.url}/category/${cat.id})` : p.category}`);
  if (real(p.origin)) out.push(`- Origin (উৎস): ${p.origin}`);
  out.push(`- Seller: ${site.name} (${site.nameLatin}), ${site.url}`, "");
  out.push("## দাম (Prices, BDT)", "");
  for (const v of p.variants) {
    const sold = v.stock !== undefined && v.stock <= 0 ? " (স্টকে নেই / out of stock)" : "";
    const was = v.compareAt ? ` (আগে ${taka(v.compareAt)})` : "";
    out.push(`- ${v.label}: ${taka(v.price)}${was}${sold}`);
  }
  out.push("");
  out.push("## ডেলিভারি (Delivery)", "");
  out.push(`- ${dhaka.label}: ${taka(dhaka.fee)}, ${dhaka.days}`);
  if (!dhakaOnly) out.push(`- ${outside.label}: ${taka(outside.fee)}, ${outside.days}`);
  else out.push("- শুধু ঢাকার ভেতরে ডেলিভারি (Dhaka only)");
  if (cat?.policy) out.push(`- ${cat.policy}`);
  out.push("");
  if (p.facts.length) {
    out.push(`## ${cat?.factsTitle ?? "পণ্যের তথ্য"}`, "", "| | |", "|---|---|");
    for (const f of p.facts) out.push(`| ${clean(f.label)} | ${clean(f.value)} |`);
    out.push("");
  }
  for (const s of p.sections) out.push(`## ${clean(s.q)}`, "", clean(s.a), "");
  const faqs = [...p.faq, ...(cat?.faq ?? [])];
  if (faqs.length) {
    out.push("## প্রশ্ন ও উত্তর (FAQ)", "");
    for (const f of faqs) out.push(`**${clean(f.q)}**`, "", clean(f.a), "");
  }
  out.push(`Order / source: ${site.url}/products/${p.slug}`, "");
  return out.join("\n");
}

async function categoryMarkdown(slug: string): Promise<string | null> {
  const catalog = await getCatalog();
  const c = findCategory(catalog, slug);
  if (!c) return null;
  const out = [`# ${c.label}`, ""];
  if (c.intro) out.push(one(c.intro), "");
  if (c.policy) out.push(`> ${c.policy}`, "");
  out.push("## পণ্য (Products)", "");
  for (const p of productsInCategory(catalog, c.id)) {
    const prices = p.variants.map((v) => `${v.label} ${taka(v.price)}`).join(", ");
    out.push(`- [${p.name}](${site.url}/products/${p.slug}): ${one(p.short)}. দাম: ${prices}`);
  }
  out.push("");
  if (c.faq.length) {
    out.push("## প্রশ্ন ও উত্তর (FAQ)", "");
    for (const f of c.faq) out.push(`**${one(f.q)}**`, "", one(f.a), "");
  }
  out.push(`Source: ${site.url}/category/${c.id}`, "");
  return out.join("\n");
}

async function contentMarkdown(slug: string): Promise<string | null> {
  const p = await publishedPage(slug);
  if (!p) return null;
  // The admin's text format is already a subset of Markdown (lib/markup.tsx).
  const body = p.body.replace(/\]\((\/[^)\s]*)\)/g, (_, href: string) => `](${site.url}${href})`);
  return [`# ${p.title}`, "", body.trim(), "", `Source: ${site.url}/p/${p.slug}`, ""].join("\n");
}
