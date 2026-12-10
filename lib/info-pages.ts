// The about, contact and terms pages (/about, /contact, /terms). The text is
// built from the store settings (Admin → সেটিংস), so delivery charges, payment
// methods and contact details stay correct. The same content is rendered as HTML
// (components/info-page.tsx) and as Markdown for AI agents (lib/markdown.ts).
// Placeholder values are left out, never published.

import { placeText, real, realPhone } from "./business";
import { site, taka } from "./site";
import { paymentNames, phoneText, waLink, type StoreSettings } from "./store-config";
import type { CategoryInfo } from "./products";

export const INFO_SLUGS = ["about", "contact", "terms"] as const;
export type InfoSlug = (typeof INFO_SLUGS)[number];

export type InfoItem = { text: string; href?: string };
export type InfoSection = { heading: string; paragraphs?: string[]; items?: InfoItem[] };
export type InfoPage = {
  slug: InfoSlug;
  /** schema.org page type. */
  type: "AboutPage" | "ContactPage" | "WebPage";
  title: string;
  description: string;
  sections: InfoSection[];
};

export const INFO_TITLES: Record<InfoSlug, string> = {
  about: "আমাদের সম্পর্কে",
  contact: "যোগাযোগ",
  terms: "শর্তাবলি ও ফেরত নীতি",
};

export function isInfoSlug(s: string): s is InfoSlug {
  return (INFO_SLUGS as readonly string[]).includes(s);
}

export function infoPage(slug: InfoSlug, s: StoreSettings, categories: CategoryInfo[]): InfoPage {
  const c = s.contact;
  const place = placeText(c);
  const phone = realPhone(c.phone);
  const founder = real(c.founder);
  const hours = real(c.hours);
  const pay = paymentNames(s.payments);
  const { dhaka, outside } = s.delivery;
  const dhakaOnly = categories.filter((x) => !x.zones.includes("outside")).map((x) => x.label);

  const contactItems: InfoItem[] = [
    ...(phone ? [{ text: `ফোন: ${phoneText(phone)}`, href: `tel:${phone}` }] : []),
    ...(phone && real(c.whatsapp) ? [{ text: "হোয়াটসঅ্যাপে লিখুন", href: waLink(c.whatsapp) }] : []),
    { text: "ফেসবুক পেজ", href: site.facebook },
    ...(place ? [{ text: `ঠিকানা: ${place}, বাংলাদেশ` }] : []),
    ...(hours ? [{ text: `সময়: ${hours}` }] : []),
  ];

  if (slug === "about") {
    return {
      slug,
      type: "AboutPage",
      title: INFO_TITLES.about,
      description: `${site.name} (${site.nameLatin}) কারা, কী তৈরি করে আর কীভাবে অর্ডার করবেন।`,
      sections: [
        {
          heading: "মুসুফি কী?",
          paragraphs: [
            `${site.name} (${site.nameLatin}) একটি বেকারি ও মিষ্টির দোকান${place ? `, ঠিকানা ${place}` : ""}। আমাদের প্রধান পণ্য প্রতিদিন ভোরে সেঁকা পাউরুটি আর মাটির হাঁড়ির দই; সাথে মিষ্টি, কেক, পেস্ট্রি আর কুকিজ, সব নিজেদের রান্নাঘরে তৈরি। সব খাবার ১০০% হালাল। দোকানে এসে কিনতে পারেন, অথবা অনলাইনে অর্ডার করে ঘরে ডেলিভারি বা দোকান থেকে নিতে পারেন।`,
            `আমাদের কথা: ${site.slogan}।`,
          ],
        },
        {
          heading: "কী কী পাওয়া যায়?",
          items: categories.map((x) => ({ text: `${x.label}: ${x.blurb}`, href: `/category/${x.id}` })),
        },
        {
          heading: "কীভাবে তৈরি করি?",
          items: [
            { text: "১০০% হালাল: প্রতিটি উপকরণ হালাল, মাংসের পুরে শুধু হালাল মুরগি।" },
            { text: "ভালো উপকরণ: আসল মাখন, খাঁটি গরুর দুধ, তাজা ক্রিম।" },
            { text: "প্রতিদিন তাজা: প্রতিদিন সকালে তৈরি, আগের দিনের কিছু বিক্রি করি না।" },
            { text: "যত্নে প্যাকিং: দই মাটির হাঁড়িতে, কেক শক্ত বাক্সে, মিষ্টি লিক-প্রুফ বাক্সে।" },
            { text: "ডেলিভারি বা পিকআপ: ফোনে নিশ্চিত করে পাঠাই, অথবা দোকান থেকে নিয়ে যান।" },
          ],
        },
        ...(founder ? [{ heading: "কে চালায়?", paragraphs: [`মুসুফির প্রতিষ্ঠাতা ${founder}।`] }] : []),
        { heading: "যোগাযোগ", items: [...contactItems, { text: "শর্তাবলি ও ফেরত নীতি", href: "/terms" }] },
      ],
    };
  }

  if (slug === "contact") {
    return {
      slug,
      type: "ContactPage",
      title: INFO_TITLES.contact,
      description: `${site.name}-এর সাথে যোগাযোগ: ফোন, হোয়াটসঅ্যাপ, ফেসবুক${place ? " ও ঠিকানা" : ""}।`,
      sections: [
        { heading: "কীভাবে যোগাযোগ করবেন?", items: contactItems },
        {
          heading: "অর্ডার নিয়ে প্রশ্ন",
          paragraphs: [
            "অর্ডারের অবস্থা লগইন করে আমার অ্যাকাউন্ট পেজে দেখা যায়। অর্ডারের পর আমরা ফোন করে নিশ্চিত করি।",
            "নষ্ট বা ভুল পণ্য পেলে ২৪ ঘণ্টার মধ্যে ছবি তুলে হোয়াটসঅ্যাপে পাঠান।",
          ],
          items: [{ text: "আমার অ্যাকাউন্ট", href: "/account" }],
        },
      ],
    };
  }

  return {
    slug,
    type: "WebPage",
    title: INFO_TITLES.terms,
    description: `${site.name} থেকে কেনাকাটার নিয়ম: দাম, ডেলিভারি, পেমেন্ট, ফেরত ও টাকা ফেরত।`,
    sections: [
      {
        heading: "অর্ডার",
        paragraphs: [
          "ওয়েবসাইটে ইমেইল দিয়ে অ্যাকাউন্ট খুলে অর্ডার করা যায়; হোয়াটসঅ্যাপ বা ফোনেও অর্ডার নেওয়া হয়। অর্ডারের পর আমরা ফোন করে নিশ্চিত করি।",
        ],
      },
      {
        heading: "দাম",
        paragraphs: ["সব দাম বাংলাদেশি টাকায় (৳), পণ্যের পেজে লেখা থাকে। পরিমাণ বদলালে দাম বদলায়। ডেলিভারি চার্জ আলাদা।"],
      },
      {
        heading: "ডেলিভারি",
        items: [
          { text: `${dhaka.label}: ${taka(dhaka.fee)}, ${dhaka.days}` },
          { text: `${outside.label}: ${taka(outside.fee)}, ${outside.days}` },
          ...(s.freeDeliveryOver ? [{ text: `${taka(s.freeDeliveryOver)} বা তার বেশি কেনাকাটায় ডেলিভারি ফ্রি` }] : []),
          ...(dhakaOnly.length ? [{ text: `${dhakaOnly.join(", ")} শুধু ঢাকার ভেতরে পাঠানো হয়` }] : []),
          ...(s.pickup.enabled && real(c.address) ? [{ text: `দোকান থেকে নেওয়া: ডেলিভারি চার্জ নেই, ঠিকানা ${c.address}` }] : []),
        ],
      },
      ...(pay.length ? [{ heading: "পেমেন্ট", paragraphs: [`${pay.join(", ")}। ক্যাশ অন ডেলিভারিতে পণ্য হাতে পেয়ে টাকা দিন।`] }] : []),
      {
        heading: "ফেরত ও টাকা ফেরত",
        paragraphs: [
          "কেক ও মিষ্টি ডেলিভারির সময়ই খুলে দেখে নিন। কিছু নষ্ট, ভাঙা বা ভুল পেলে ২৪ ঘণ্টার মধ্যে ছবি তুলে হোয়াটসঅ্যাপে পাঠান। আমরা পণ্য বদলে দেব বা টাকা ফেরত দেব।",
        ],
      },
      {
        heading: "ব্যক্তিগত তথ্য",
        paragraphs: ["নাম, ফোন নম্বর, ইমেইল আর ঠিকানা শুধু অর্ডার পৌঁছে দিতে ও যোগাযোগ করতে ব্যবহার করা হয়।"],
      },
      { heading: "প্রশ্ন থাকলে", items: [{ text: "যোগাযোগ পেজ", href: "/contact" }] },
    ],
  };
}
