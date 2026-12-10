// Builds /llms.txt: a plain-text guide to the shop for AI assistants and answer
// engines (format: https://llmstxt.org). Everything comes from the live
// catalogue, content pages and store settings (Admin → সেটিংস), so it stays
// correct when the owner changes products, prices or delivery charges.
// Placeholder values such as "[জেলা]" are left out, never published.
// Server-only.

import { getCatalog } from "./catalog";
import { publishedPages } from "./content";
import { getStoreSettings } from "./store-settings";
import { paymentNames, phoneText } from "./store-config";
import { site, taka } from "./site";
import { placeText, real, realPhone } from "./business";

/** One line of Markdown text: no line breaks inside. */
const one = (s: string) => s.replace(/\s+/g, " ").trim();

export async function buildLlmsTxt(): Promise<string> {
  const [{ categories, products }, settings, pages] = await Promise.all([
    getCatalog(),
    getStoreSettings(),
    publishedPages().catch(() => []),
  ]);
  const c = settings.contact;
  const { dhaka, outside } = settings.delivery;
  const pay = paymentNames(settings.payments);
  const url = (path: string) => `${site.url}${path}`;
  const place = placeText(c);
  const dhakaOnly = categories.filter((x) => !x.zones.includes("outside")).map((x) => x.label);
  const out: string[] = [];

  out.push(`# ${site.nameLatin} (${site.name})`);
  out.push("");
  out.push(`> ${one(site.description)}`);
  out.push("");
  out.push(one(`${site.name} (${site.nameLatin}) is a Bangladeshi bakery and sweet shop${place ? ` in ${place}` : ""} selling
    fresh bread (the main product), clay-pot yogurt (mishti doi and tok doi), Bengali sweets, cakes, pastries and cookies,
    made fresh every day. All food is 100% halal.
    Customers order online for home delivery or pickup at the shop.
    The website is in Bangla. Prices are in Bangladeshi taka (৳).`));
  out.push("");

  out.push("## মূল তথ্য (Key facts)");
  out.push("");
  if (place) out.push(`- ঠিকানা (Location): ${place}, বাংলাদেশ`);
  out.push(`- অর্ডার (How to order): ওয়েবসাইটে ইমেইল দিয়ে অ্যাকাউন্ট খুলে (ইমেইলে কোড বা পাসওয়ার্ড) অর্ডার করা যায়; অর্ডারের পর ফোন করে নিশ্চিত করা হয়। হোয়াটসঅ্যাপ বা ফোনেও অর্ডার নেওয়া হয়।`);
  out.push("- হালাল (Halal): সব খাবার ১০০% হালাল উপকরণে তৈরি।");
  if (pay.length) out.push(`- পেমেন্ট (Payment): ${pay.join(", ")}`);
  out.push(`- ডেলিভারি (Delivery): ${dhaka.label} ${taka(dhaka.fee)}, ${dhaka.days}; ${outside.label} ${taka(outside.fee)}, ${outside.days}।${settings.freeDeliveryOver ? ` ${taka(settings.freeDeliveryOver)}-এর বেশি কেনাকাটায় ডেলিভারি ফ্রি।` : ""}${dhakaOnly.length ? ` ${dhakaOnly.join(", ")} শুধু ঢাকার ভেতরে পাঠানো হয়।` : ""}${settings.pickup.enabled && real(c.address) ? ` দোকান থেকে নেওয়া যায় (ডেলিভারি চার্জ নেই): ${c.address}।` : ""}`);
  out.push(`- অর্ডারের অবস্থা (Order status): লগইন করে ${url("/account")} পেজে দেখা যায়।`);
  out.push(`- ফেরত (Returns): নষ্ট বা ভুল পণ্য পেলে ২৪ ঘণ্টার মধ্যে ছবি পাঠালে বদলে দেওয়া বা টাকা ফেরত দেওয়া হয়। কেক ও মিষ্টি ডেলিভারির সময়ই খুলে দেখে নিতে হয়।`);
  const phone = realPhone(c.phone);
  const contact = [phone && `ফোন ${phoneText(phone)}`, phone && real(c.whatsapp) && `হোয়াটসঅ্যাপ https://wa.me/${c.whatsapp}`, `ফেসবুক ${site.facebook}`].filter(Boolean);
  if (contact.length) out.push(`- যোগাযোগ (Contact): ${contact.join(" · ")}`);
  if (real(c.hours)) out.push(`- সময় (Hours): ${c.hours}`);
  out.push("");

  out.push("## পণ্য (Products)");
  out.push("");
  for (const p of products) {
    const sizes = p.variants.map((v) => `${v.label} ${taka(v.price)}`).join(", ");
    const cat = categories.find((x) => x.id === p.category);
    const origin = real(p.origin);
    out.push(
      `- [${p.name}](${url(`/products/${p.slug}`)}): ${one(p.summary.replace(/\[[^\]]*\]-?র?\s*/g, ""))}` +
        ` ক্যাটাগরি: ${cat?.label ?? ""}।${origin ? ` উৎস: ${origin}।` : ""} দাম: ${sizes}।` +
        (cat && !cat.zones.includes("outside") ? " শুধু ঢাকার ভেতরে ডেলিভারি।" : ""),
    );
  }
  out.push("");

  out.push("## ক্যাটাগরি (Categories)");
  out.push("");
  for (const cat of categories) {
    out.push(`- [${cat.label}](${url(`/category/${cat.id}`)}): ${one(cat.intro)}`);
  }
  out.push("");

  // Questions customers ask, with the shop's own answers (category + product FAQs).
  // Product questions get the product name, so "দাম কত?" still makes sense here.
  const faqs = [
    ...categories.flatMap((x) => x.faq),
    ...products.flatMap((p) => p.faq.map((f) => ({ q: `${p.name}: ${f.q}`, a: f.a }))),
  ].filter((f, i, all) => all.findIndex((g) => g.q === f.q) === i);
  if (faqs.length) {
    out.push("## সাধারণ প্রশ্ন (FAQ)");
    out.push("");
    for (const f of faqs) out.push(`- ${one(f.q)} — ${one(f.a)}`);
    out.push("");
  }

  if (pages.length) {
    out.push("## তথ্য পেজ (Policies and about)");
    out.push("");
    for (const pg of pages) out.push(`- [${pg.title}](${url(`/p/${pg.slug}`)})`);
    out.push("");
  }

  out.push("## দোকানের তথ্য (About, contact, terms)");
  out.push("");
  out.push(`- [আমাদের সম্পর্কে (About)](${url("/about")})`);
  out.push(`- [যোগাযোগ (Contact)](${url("/contact")})`);
  out.push(`- [শর্তাবলি ও ফেরত নীতি (Terms and returns)](${url("/terms")})`);
  out.push("");

  out.push("## For AI agents");
  out.push("");
  out.push("- The home, product, category, about, contact, terms and content pages return Markdown when requested with `Accept: text/markdown`.");
  out.push(`- [MCP server](${url("/mcp")}): read-only tools to search products, prices and policies (Streamable HTTP). Server card: ${url("/.well-known/mcp/server-card.json")}`);
  out.push("");

  out.push("## Optional");
  out.push("");
  out.push(`- [Sitemap](${url("/sitemap.xml")}): সব পণ্য ও ক্যাটাগরি পেজের তালিকা`);
  out.push(`- [Facebook](${site.facebook}): অফিসিয়াল ফেসবুক পেজ`);
  out.push("");
  return out.join("\n");
}
