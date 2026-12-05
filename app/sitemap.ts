import type { MetadataRoute } from "next";
import { getCatalog } from "@/lib/catalog";
import { publishedPages } from "@/lib/content";
import { INFO_SLUGS } from "@/lib/info-pages";
import { site } from "@/lib/site";
import { storeSettingsUpdatedAt } from "@/lib/store-settings";

/** Latest of several ISO times (undefined when none is known). */
function latest(...times: (string | Date | undefined | null)[]): string | undefined {
  const ms = times.map((t) => (t ? new Date(t).getTime() : NaN)).filter((n) => !Number.isNaN(n));
  return ms.length ? new Date(Math.max(...ms)).toISOString() : undefined;
}

// Every URL carries <lastmod> when the database knows when it changed, so agents
// and search engines can fetch only what is new.
export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [{ categories, products }, pages, settingsAt] = await Promise.all([getCatalog(), publishedPages(), storeSettingsUpdatedAt()]);
  // Without a database time (starter catalogue), the deploy time is when the content last changed.
  const lm = (t: string | undefined) => {
    const v = t ?? latest(process.env.BUILD_TIME);
    return v ? { lastModified: v } : {};
  };
  const catalogAt = latest(...categories.map((c) => c.updatedAt), ...products.map((p) => p.updatedAt));
  const siteAt = latest(catalogAt, settingsAt, ...pages.map((p) => p.updated_at));
  return [
    { url: site.url, ...lm(siteAt), changeFrequency: "weekly", priority: 1 },
    ...categories.map((c) => ({
      url: `${site.url}/category/${c.id}`,
      ...lm(latest(c.updatedAt, ...products.filter((p) => p.category === c.id).map((p) => p.updatedAt))),
      changeFrequency: "weekly" as const,
      priority: 0.9,
    })),
    ...products.map((p) => ({
      url: `${site.url}/products/${p.slug}`,
      ...lm(latest(p.updatedAt, categories.find((c) => c.id === p.category)?.updatedAt, settingsAt)),
      changeFrequency: "weekly" as const,
      priority: 0.8,
    })),
    ...INFO_SLUGS.map((slug) => ({
      url: `${site.url}/${slug}`,
      ...lm(slug === "about" ? latest(settingsAt, catalogAt) : settingsAt),
      changeFrequency: "monthly" as const,
      priority: 0.5,
    })),
    ...pages.map((p) => ({ url: `${site.url}/p/${p.slug}`, ...lm(latest(p.updated_at)), changeFrequency: "monthly" as const, priority: 0.5 })),
  ];
}
