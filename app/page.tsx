import Link from "next/link";
import { Faq, faqJsonLd, type QA } from "@/components/faq";
import { CalendarIcon, CashIcon, HalalIcon, PinIcon, TruckIcon, WhatsAppIcon } from "@/components/icons";
import { JsonLd } from "@/components/json-ld";
import { ProductPhoto } from "@/components/product-photo";
import { ProductShelf } from "@/components/product-shelf";
import { TasteFinder } from "@/components/taste-finder";
import { AddToCartButton } from "@/components/add-to-cart-button";
import { getCatalog, productsInCategory } from "@/lib/catalog";
import { toCard } from "@/lib/products";
import { bn, site, taka } from "@/lib/site";
import { paymentNames, phoneText, waLink, type StoreSettings } from "@/lib/store-config";
import { getStoreSettings } from "@/lib/store-settings";
import { STORE_ID, WEBSITE_ID } from "@/lib/business";
import type { CategoryInfo, Product } from "@/lib/products";


// Home page is organised as the questions a first-time visitor asks, in order.
// Each section heading is the question; the line under it is the direct answer.
function faqsFor(s: StoreSettings, categories: CategoryInfo[]): QA[] {
  const { dhaka, outside } = s.delivery;
  const local = categories.filter((c) => !c.zones.includes("outside")).map((c) => c.label);
  const anywhere = categories.filter((c) => c.zones.includes("outside")).map((c) => c.label);
  return [
  {
    q: "মুসুফি কী?",
    a: "মুসুফি একটি বেকারি ও মিষ্টির দোকান। আমাদের প্রধান পণ্য প্রতিদিন ভোরে সেঁকা পাউরুটি আর মাটির হাঁড়িতে জমানো দই; সাথে রসগোল্লা, রসমালাই, কেক আর কুকিজ। সব আমাদের নিজেদের রান্নাঘরে তৈরি। দোকানে এসে কিনতে পারেন, আবার অনলাইনেও অর্ডার করতে পারেন।",
  },
  {
    q: "সব খাবার কি হালাল?",
    a: "হ্যাঁ, মুসুফির সব খাবার ১০০% হালাল। প্রতিটি উপকরণ আমরা নিজেরা যাচাই করে কিনি, আর মাংসের পুরে শুধু হালাল মুরগি ব্যবহার করি।",
  },
  {
    q: "দোকান থেকে নিজে নেওয়া যায়?",
    a: s.pickup.enabled
      ? `হ্যাঁ। অর্ডার করার সময় ‘দোকান থেকে নেব’ বেছে নিন, ডেলিভারি চার্জ লাগবে না। ${s.pickup.note}`
      : "এখন শুধু হোম ডেলিভারি চালু আছে। দোকানে এসেও সরাসরি কিনতে পারেন।",
  },
  {
    q: "ডেলিভারি চার্জ কত এবং কত সময় লাগে?",
    a: `${dhaka.label} ${taka(dhaka.fee)}, ${dhaka.days}। ${outside.label} ${taka(outside.fee)}, ${outside.days}।${local.length ? ` ${local.join(", ")} তাজা রাখতে শুধু ঢাকার ভেতরে পাঠানো হয়।` : ""}${local.length && anywhere.length ? ` ${anywhere.join(", ")} সারা দেশে যায়।` : ""}`,
  },
  {
    q: "কেকের ওপর নাম লেখা যায়? কত আগে অর্ডার করব?",
    a: "হ্যাঁ, বিনা খরচে। অর্ডার নিশ্চিত করার ফোনে লেখাটি বলে দিন। সাধারণ কেক অন্তত ৬ ঘণ্টা আগে, বিশেষ ডিজাইনের কেক ১ দিন আগে অর্ডার করুন।",
  },
  {
    q: "খাবারের স্বাদ কেমন তা আগে জানব কীভাবে?",
    a: "প্রতিটি খাবারের পেজে স্বাদের মাপ (মিষ্টি, ক্রিমি, মচমচে), মুখে কেমন লাগে, ঘ্রাণ আর কী দিয়ে খেতে ভালো লাগে তা লেখা আছে। হোম পেজের ‘আজ কেমন স্বাদ চান?’ অংশে মন মতো স্বাদ বেছে নিলেই মিলে যাওয়া খাবার দেখাবে।",
  },
  {
    q: "পণ্য নষ্ট বা ভাঙা পেলে কী করব?",
    a: "ডেলিভারির সময়ই বাক্স খুলে দেখুন। সমস্যা থাকলে নেবেন না, অথবা ২৪ ঘণ্টার মধ্যে ছবি তুলে হোয়াটসঅ্যাপে পাঠান। আমরা বদলে দেব বা টাকা ফেরত দেব।",
  },
];
}

/** Home page as a WebPage holding the full product list (Product + AggregateOffer each). */
function homeJsonLd(products: Product[]) {
  return {
    "@context": "https://schema.org",
    "@type": "WebPage",
    "@id": `${site.url}/#webpage`,
    url: site.url,
    name: `${site.name} | তাজা পাউরুটি, দই ও মিষ্টি · ১০০% হালাল`,
    description: site.description,
    inLanguage: "bn",
    isPartOf: { "@id": WEBSITE_ID },
    about: { "@id": STORE_ID },
    mainEntity: {
      "@type": "ItemList",
      name: "মুসুফির সব খাবার",
      numberOfItems: products.length,
      itemListElement: products.map((p, i) => {
        const prices = p.variants.map((v) => v.price);
        const url = `${site.url}/products/${p.slug}`;
        const image = p.images?.find((im) => im.src)?.src;
        return {
          "@type": "ListItem",
          position: i + 1,
          item: {
            "@type": "Product",
            name: p.name,
            description: p.summary || p.short,
            url,
            ...(image ? { image: `${site.url}${image}` } : {}),
            brand: { "@type": "Brand", name: site.name },
            offers: {
              "@type": "AggregateOffer",
              priceCurrency: "BDT",
              lowPrice: Math.min(...prices),
              highPrice: Math.max(...prices),
              offerCount: prices.length,
              url,
              seller: { "@id": STORE_ID },
            },
          },
        };
      }),
    },
  };
}

export default async function Home() {
  const [catalog, settings] = await Promise.all([getCatalog(), getStoreSettings()]);
  const { dhaka } = settings.delivery;
  const { categories, products } = catalog;
  const faqs = faqsFor(settings, categories);
  const anywhere = categories.filter((c) => c.zones.includes("outside")).map((c) => c.label);
  const cards = products.map(toCard);
  const contact = settings.contact;
  // Featured = first product in the admin's sort order.
  const featured = products[0];
  const fv = featured?.variants[featured.defaultVariant];
  return (
    <>
      <section className="hero" aria-labelledby="h-home">
        <div className="wrap hero-grid">
          <div>
            <div className="hero-badges">
              <p className="slogan">{site.slogan}</p>
              <p className="halal-badge"><HalalIcon />১০০% হালাল</p>
            </div>
            <h1 id="h-home">ভোরে সেঁকা <em>তাজা পাউরুটি</em> আর মাটির হাঁড়ির <em>মিষ্টি দই</em></h1>
            <p className="lead">
              প্রতিদিন ভোরে আমাদের রান্নাঘরে আসল মাখন আর খাঁটি গরুর দুধ দিয়ে তৈরি, সাথে রসগোল্লা, রসমালাই, কেক আর কুকিজ। সব খাবার ১০০% হালাল। অনলাইনে অর্ডার করুন, ঘরে পৌঁছে দেব{settings.pickup.enabled ? " অথবা দোকান থেকে নিয়ে যান" : ""}।
            </p>
            <div className="hero-actions">
              <a className="btn btn-primary btn-lg" href="#taste">স্বাদ বেছে অর্ডার করুন</a>
              <a className="btn btn-ghost btn-lg" href="#shop">দোকানের ঠিকানা</a>
            </div>
            <nav className="hero-cats" aria-label="কী খেতে চান?">
              <p>কী খেতে চান?</p>
              <ul>
                {categories.map((c) => (
                  <li key={c.id}><Link href={`/category/${c.id}`}>{c.label}</Link></li>
                ))}
              </ul>
            </nav>
          </div>

          {featured && fv && (
          <article className="hero-pick" aria-labelledby="h-pick">
            <Link href={`/products/${featured.slug}`} className="hp-media" tabIndex={-1} aria-hidden="true">
              <ProductPhoto label="" art={featured.art} src={featured.images?.[0]?.src} />
              <span className="tag">আজকের স্পেশাল</span>
            </Link>
            <div className="hp-body">
              <h2 id="h-pick"><Link href={`/products/${featured.slug}`}>{featured.name}</Link></h2>
              {featured.taste ? (
                <p className="hp-taste">“{featured.taste.oneLine}”</p>
              ) : (
                <p className="meta">{featured.short}</p>
              )}
              <p className="hp-price num"><b>{taka(fv.price)}</b> <span>{fv.label}</span></p>
              <div className="hp-actions">
                <AddToCartButton
                  item={{ slug: featured.slug, variant: featured.defaultVariant, name: featured.name, label: fv.label, price: fv.price, image: featured.images?.[0]?.src, art: featured.art }}
                  soldOut={fv.stock !== undefined && fv.stock <= 0}
                />
                <a className="btn btn-ghost" href={waLink(contact.whatsapp, `আসসালামু আলাইকুম, ${featured.name} সম্পর্কে জানতে চাই।`)} target="_blank" rel="noopener"><WhatsAppIcon />প্রশ্ন করুন</a>
              </div>
            </div>
          </article>
          )}
        </div>

        <div className="wrap">
          <ul className="promise" aria-label="কেন মুসুফি থেকে কিনবেন">
            <li><HalalIcon /><span><b>১০০% হালাল</b>প্রতিটি উপকরণ যাচাই করা</span></li>
            <li><CalendarIcon /><span><b>প্রতিদিন তাজা</b>আগের দিনের কিছু বিক্রি করি না</span></li>
            <li><TruckIcon /><span><b>ঘরে ডেলিভারি</b>ঢাকায় {dhaka.days}</span></li>
            {settings.pickup.enabled ? (
              <li><PinIcon /><span><b>দোকান থেকে পিকআপ</b>ডেলিভারি চার্জ নেই</span></li>
            ) : (
              <li><CashIcon /><span><b>হাতে পেয়ে টাকা</b>ক্যাশ, বিকাশ বা নগদ</span></li>
            )}
          </ul>
        </div>
      </section>

      <section className="block" id="taste" aria-labelledby="h-taste-find">
        <div className="wrap">
          <div className="sec-head">
            <div>
              <h2 id="h-taste-find">আজ কেমন স্বাদ চান?</h2>
              <p>মনের মতো স্বাদ বেছে নিন, মিলে যাওয়া খাবার নিচে দেখাবে। পছন্দ হলে সরাসরি কার্টে যোগ করুন।</p>
            </div>
          </div>
          <TasteFinder items={cards} />
        </div>
      </section>

      <section className="block" id="categories" aria-labelledby="h-cats">
        <div className="wrap">
          <div className="sec-head">
            <div>
              <h2 id="h-cats">মুসুফিতে কী কী পাওয়া যায়?</h2>
              <p>{bn(categories.length)}টি ধরনে {bn(products.length)}টি খাবার। ধরনে ঢুকলে দাম, স্বাদ আর ডেলিভারির নিয়ম দেখতে পাবেন।</p>
            </div>
          </div>
          <ul className="cat-tiles">
            {categories.map((c) => (
              <li key={c.id}>
                <Link href={`/category/${c.id}`}>
                  <span className="ct-art"><ProductPhoto label="" art={c.art ?? "cake"} /></span>
                  <span className="ct-text">
                    <b>{c.label}</b>
                    <small>{c.blurb}</small>
                    <small className="ct-count num">{bn(productsInCategory(catalog, c.id).length)}টি খাবার →</small>
                  </span>
                </Link>
              </li>
            ))}
          </ul>
        </div>
      </section>

      <section className="block" id="products" aria-labelledby="h-products" style={{ paddingTop: 8 }}>
        <div className="wrap">
          <div className="sec-head">
            <div>
              <h2 id="h-products">সব খাবার ও দাম</h2>
              <p>পরিমাণ বদলালে দাম বদলে যায়। ডেলিভারি চার্জ আলাদা{settings.pickup.enabled ? ", দোকান থেকে নিলে লাগে না" : ""}।</p>
            </div>
          </div>
          <ProductShelf items={cards} categories={categories.map((c) => ({ id: c.id, label: c.label }))} />
        </div>
      </section>

      <section className="block band" aria-labelledby="h-process">
        <div className="wrap">
          <div className="sec-head">
            <div>
              <h2 id="h-process">কীভাবে তৈরি হয়?</h2>
              <p>ওভেন থেকে আপনার প্লেট পর্যন্ত চারটি ধাপ</p>
            </div>
          </div>
          <ol className="steps">
            <li><b>হালাল, ভালো উপকরণ</b><p>১০০% হালাল উপকরণ: আসল মাখন, খাঁটি গরুর দুধ আর তাজা ক্রিম। মার্জারিন বা কৃত্রিম রং নয়।</p></li>
            <li><b>প্রতিদিন সকালে তৈরি</b><p>পাউরুটি ভোরে সেঁকা, দই আগের রাতে হাঁড়িতে জমানো। আগের দিনের কিছু বিক্রি করি না।</p></li>
            <li><b>যত্নে প্যাকিং</b><p>দই মাটির হাঁড়িতে, কেক শক্ত বাক্সে, মিষ্টি লিক-প্রুফ বাক্সে।</p></li>
            <li><b>ডেলিভারি বা পিকআপ</b><p>ফোনে নিশ্চিত করে পাঠাই, অথবা তৈরি হলে জানাই, দোকান থেকে নিয়ে যান।</p></li>
          </ol>
        </div>
      </section>

      <section className="block" aria-label="দোকান, অর্ডারের নিয়ম ও আমাদের গল্প">
        <div className="wrap two">
          <aside className="panel shop-card" id="shop" aria-labelledby="h-shop">
            <h2 id="h-shop">আমাদের দোকানে আসুন</h2>
            <p>সরাসরি দোকানে এসে কিনতে পারেন, অথবা অনলাইনে অর্ডার করে তৈরি হলে নিয়ে যান।</p>
            <dl className="shop-facts">
              <div><dt><PinIcon />ঠিকানা</dt><dd>{contact.address}{contact.district ? `, ${contact.district}` : ""}</dd></div>
              {contact.hours && <div><dt><CalendarIcon />খোলা</dt><dd>{contact.hours}</dd></div>}
              <div><dt><WhatsAppIcon />ফোন / হোয়াটসঅ্যাপ</dt><dd><a href={`tel:${contact.phone}`} className="num">{phoneText(contact.phone)}</a></dd></div>
            </dl>
            <div className="shop-actions">
              <a className="btn btn-primary" href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${contact.address} ${contact.district}`)}`} target="_blank" rel="noopener">ম্যাপে দেখুন</a>
              <a className="btn btn-ghost" href={waLink(contact.whatsapp, "আসসালামু আলাইকুম, অর্ডার করতে চাই।")} target="_blank" rel="noopener"><WhatsAppIcon />হোয়াটসঅ্যাপে অর্ডার</a>
            </div>
          </aside>
          <aside className="panel soft" id="delivery" aria-labelledby="h-delivery">
            <h2 id="h-delivery">কীভাবে অর্ডার করবেন?</h2>
            <ol className="howto">
              <li>খাবার আর পরিমাণ বেছে কার্টে যোগ করুন</li>
              <li>হোম ডেলিভারি{settings.pickup.enabled ? " বা দোকান থেকে নেওয়া" : ""} বেছে নিন, নাম আর মোবাইল নম্বর দিন</li>
              <li>আমরা ফোন করে অর্ডার নিশ্চিত করব</li>
            </ol>
            <table className="fee-table num">
              <caption className="sr-only-x">ডেলিভারি চার্জ</caption>
              <tbody>
                <tr><th scope="row">{dhaka.label} ({dhaka.days})</th><td>{taka(dhaka.fee)}</td></tr>
                {anywhere.length > 0 && <tr><th scope="row">{settings.delivery.outside.label} ({anywhere.length < categories.length ? `শুধু ${anywhere.join(", ")}` : settings.delivery.outside.days})</th><td>{taka(settings.delivery.outside.fee)}</td></tr>}
                {settings.pickup.enabled && <tr><th scope="row">দোকান থেকে নিলে</th><td>৳০</td></tr>}
              </tbody>
            </table>
            <div className="pay" aria-label="পেমেন্টের উপায়">
              {paymentNames(settings.payments).map((p) => <span key={p}>{p}</span>)}
            </div>
          </aside>
        </div>
        <div className="wrap">
          <article className="panel" id="story" aria-labelledby="h-story" style={{ marginTop: 24 }}>
            <h2 id="h-story">মুসুফির রান্নাঘরে কারা?</h2>
            <div className="who">
              <div className="avatar">আপনার ছবি</div>
              <div>
                <b>{contact.founder}</b>
                <br />
                <span style={{ color: "var(--muted)", fontSize: ".9rem" }}>প্রতিষ্ঠাতা, মুসুফি · {contact.district}</span>
              </div>
            </div>
            {/* TODO: owner's own words — why they started, whose recipes, what makes the shop special. */}
            <p>
              এখানে আপনার নিজের কথায় ৩–৪ লাইন থাকবে: কবে দোকান শুরু করলেন, কার রেসিপি, কোন খাবারটা সবাই বারবার নিতে আসে। আসল মানুষ, আসল রান্নাঘরের ছবি থাকলে ক্রেতা আর এআই সার্চ দুটোই বেশি বিশ্বাস করে।
            </p>
            <p><Link href="/about">আমাদের সম্পর্কে</Link> · <Link href="/contact">যোগাযোগ</Link> · <Link href="/terms">শর্তাবলি ও ফেরত নীতি</Link></p>
          </article>
        </div>
      </section>

      <section className="block" id="faq" aria-labelledby="h-faq" style={{ paddingTop: 8 }}>
        <div className="wrap">
          <div className="sec-head"><h2 id="h-faq">আরও প্রশ্ন</h2></div>
          <Faq items={faqs} openFirst />
        </div>
      </section>
      <JsonLd data={faqJsonLd(faqs)} />
      <JsonLd data={homeJsonLd(products)} />
    </>
  );
}
