// Business facts shared by the structured data (JSON-LD), the about / contact /
// terms pages, the Markdown views and llms.txt. Placeholder values such as
// "[জেলা]" or the dummy phone number are treated as missing, never published.
import { site } from "./site";
import { paymentNames, type StoreSettings } from "./store-config";

/** Real value, or null if empty or still a "[...]" placeholder. */
export function real(s: string | null | undefined): string | null {
  return s && !/\[.*\]/.test(s) ? s.trim() : null;
}

/** The shop phone, or null while it is still the dummy number. */
export function realPhone(phone: string): string | null {
  return real(phone) && phone !== "01700000000" ? phone : null;
}

/** "address, district" with placeholders left out ("" when neither is set). */
export function placeText(c: StoreSettings["contact"]): string {
  return [real(c.address), real(c.district)].filter(Boolean).join(", ");
}

/** schema.org PostalAddress. Country is always known; street and district when set. */
export function postalAddress(c: StoreSettings["contact"]) {
  const street = real(c.address);
  const district = real(c.district);
  return {
    "@type": "PostalAddress",
    ...(street ? { streetAddress: street } : {}),
    ...(district ? { addressLocality: district, addressRegion: district } : {}),
    addressCountry: "BD",
  };
}

export const STORE_ID = `${site.url}/#store`;
export const WEBSITE_ID = `${site.url}/#website`;

/** The business node (schema.org Store, a kind of LocalBusiness / Organization). */
export function storeJsonLd(s: StoreSettings) {
  const c = s.contact;
  const phone = realPhone(c.phone);
  const founder = real(c.founder);
  return {
    "@context": "https://schema.org",
    "@type": "Store",
    "@id": STORE_ID,
    name: site.name,
    alternateName: site.nameLatin,
    url: site.url,
    logo: `${site.url}/favicon.ico`,
    image: `${site.url}/favicon.ico`,
    description: site.description,
    address: postalAddress(c),
    ...(phone ? { telephone: `+88${phone}` } : {}),
    contactPoint: {
      "@type": "ContactPoint",
      contactType: "customer service",
      ...(phone ? { telephone: `+88${phone}` } : {}),
      url: `${site.url}/contact`,
      availableLanguage: ["bn", "en"],
      areaServed: "BD",
    },
    ...(founder ? { founder: { "@type": "Person", name: founder } } : {}),
    // Official profile: helps search engines and AI assistants recognise the business.
    sameAs: [site.facebook],
    areaServed: { "@type": "Country", name: "Bangladesh" },
    paymentAccepted: paymentNames(s.payments).join(", "),
    currenciesAccepted: "BDT",
  };
}

/** The website node, with the site search so agents know how to search the shop. */
export function websiteJsonLd() {
  return {
    "@context": "https://schema.org",
    "@type": "WebSite",
    "@id": WEBSITE_ID,
    name: site.name,
    alternateName: site.nameLatin,
    url: site.url,
    inLanguage: "bn",
    publisher: { "@id": STORE_ID },
    potentialAction: {
      "@type": "SearchAction",
      target: { "@type": "EntryPoint", urlTemplate: `${site.url}/search?q={search_term_string}` },
      "query-input": "required name=search_term_string",
    },
  };
}
