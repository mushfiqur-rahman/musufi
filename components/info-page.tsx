// Renders an about / contact / terms page (content from lib/info-pages.ts).
import type { Metadata } from "next";
import Link from "next/link";
import { JsonLd } from "@/components/json-ld";
import { STORE_ID, WEBSITE_ID } from "@/lib/business";
import { getCatalog } from "@/lib/catalog";
import { INFO_TITLES, infoPage, type InfoItem, type InfoSlug } from "@/lib/info-pages";
import { site } from "@/lib/site";
import { getStoreSettings } from "@/lib/store-settings";

export async function infoMetadata(slug: InfoSlug): Promise<Metadata> {
  const [settings, { categories }] = await Promise.all([getStoreSettings(), getCatalog()]);
  const p = infoPage(slug, settings, categories);
  return { title: p.title, description: p.description, alternates: { canonical: `/${slug}` } };
}

function ItemLink({ item }: { item: InfoItem }) {
  if (!item.href) return <>{item.text}</>;
  if (item.href.startsWith("/")) return <Link href={item.href}>{item.text}</Link>;
  const external = item.href.startsWith("https://");
  return <a href={item.href} {...(external ? { target: "_blank", rel: "noopener" } : {})}>{item.text}</a>;
}

export async function InfoPageView({ slug }: { slug: InfoSlug }) {
  const [settings, { categories }] = await Promise.all([getStoreSettings(), getCatalog()]);
  const p = infoPage(slug, settings, categories);
  const url = `${site.url}/${slug}`;
  const ld = {
    "@context": "https://schema.org",
    "@type": p.type,
    "@id": `${url}#page`,
    url,
    name: p.title,
    description: p.description,
    inLanguage: "bn",
    isPartOf: { "@id": WEBSITE_ID },
    about: { "@id": STORE_ID },
    ...(p.type !== "WebPage" ? { mainEntity: { "@id": STORE_ID } } : {}),
    breadcrumb: {
      "@type": "BreadcrumbList",
      itemListElement: [
        { "@type": "ListItem", position: 1, name: "হোম", item: site.url },
        { "@type": "ListItem", position: 2, name: INFO_TITLES[slug], item: url },
      ],
    },
  };
  return (
    <article className="wrap auth-page wide prose-page">
      <nav className="crumbs" aria-label="আপনি এখানে আছেন"><ol><li><Link href="/">হোম</Link></li><li aria-current="page">{p.title}</li></ol></nav>
      <h1>{p.title}</h1>
      <div className="prose-body">
        <p>{p.description}</p>
        {p.sections.map((s) => (
          <section key={s.heading}>
            <h2>{s.heading}</h2>
            {s.paragraphs?.map((t) => <p key={t}>{t}</p>)}
            {s.items && s.items.length > 0 && <ul>{s.items.map((it) => <li key={it.text}><ItemLink item={it} /></li>)}</ul>}
          </section>
        ))}
      </div>
      <JsonLd data={ld} />
    </article>
  );
}
