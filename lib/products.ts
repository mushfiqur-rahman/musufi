// Catalogue TYPES, plus the STARTER catalogue used to seed the database
// (npm run db:seed) and as a fallback if the database is unreachable.
// The live shop reads products from the database via lib/catalog.ts.
import type { DeliveryZone } from "./site";

/** Category slug, e.g. "cakes". Free text since categories are managed in the admin. */
export type CategoryId = string;

export type CategoryInfo = {
  id: CategoryId;
  label: string;
  /** One-line description for tiles and cards. */
  blurb: string;
  /** Answer-first paragraph at the top of the category page (GEO). */
  intro: string;
  /** Heading for the facts table on product pages. */
  factsTitle: string;
  /** Where this category can be delivered (shop pickup is always possible). */
  zones: DeliveryZone[];
  /** Short policy line shown on product pages in this category. */
  policy: string;
  faq: { q: string; a: string }[];
  /** Illustration for the category tile until a photo exists. */
  art?: Art;
  /** Last change (ISO time), from the database; absent in the starter catalogue. */
  updatedAt?: string;
};

export const categories: CategoryInfo[] = [
  {
    id: "bakery",
    art: "bread",
    label: "পাউরুটি ও বেকারি",
    blurb: "প্রতিদিন ভোরে সেঁকা পাউরুটি, বান, ক্রোয়াসাঁ",
    intro: "মুসুফির প্রধান পণ্য পাউরুটি: ভোরে ওভেন থেকে নামানো মিল্ক ব্রেড, লাল আটার ব্রাউন ব্রেড আর নরম বান, সাথে মাখনের পরতে পরতে ক্রোয়াসাঁ আর মুচমুচে প্যাটিস। নাস্তা আর বিকেলের চায়ের জন্য। সব কিছু সেদিনই তৈরি, আগের দিনের কিছু বিক্রি করি না।",
    factsTitle: "পণ্যের তথ্য",
    zones: ["dhaka"],
    policy: "শুধু ঢাকার ভেতরে বা দোকান থেকে · সেদিনের তৈরি",
    faq: [
      { q: "কখন তাজা রুটি পাওয়া যায়?", a: "প্রতিদিন সকাল ৮টার মধ্যে প্রথম ব্যাচ আর বিকেল ৪টায় দ্বিতীয় ব্যাচ তৈরি হয়।" },
    ],
  },
  {
    id: "sweets",
    art: "doi",
    label: "দই ও মিষ্টি",
    blurb: "মাটির হাঁড়ির মিষ্টি দই, টক দই, রসগোল্লা, রসমালাই",
    intro: "মুসুফির সবচেয়ে প্রিয় মিষ্টি হলো মাটির হাঁড়িতে জমানো ঘন মিষ্টি দই। দই আর মিষ্টি খাঁটি গরুর দুধ দিয়ে প্রতিদিন তৈরি হয়। রস হালকা, তাই মিষ্টি মুখে গলে যায় কিন্তু অতিরিক্ত মিষ্টি লাগে না। কেজি বা পিস হিসেবে কেনা যায়, অনুষ্ঠানের বড় অর্ডারও নিই।",
    factsTitle: "মিষ্টির তথ্য",
    zones: ["dhaka"],
    policy: "শুধু ঢাকার ভেতরে বা দোকান থেকে · প্রতিদিনের তাজা ব্যাচ",
    faq: [
      { q: "দই আর মিষ্টি কতদিন ভালো থাকে?", a: "দই আর রসের মিষ্টি ফ্রিজে ৩–৪ দিন, সন্দেশ ফ্রিজে ২ দিন। ঠান্ডা অবস্থায় খেতে সবচেয়ে ভালো।" },
      { q: "অনুষ্ঠানের জন্য বেশি মিষ্টি নেওয়া যায়?", a: "হ্যাঁ। ১০ কেজির বেশি হলে ১ দিন আগে ফোন বা হোয়াটসঅ্যাপে জানান।" },
    ],
  },
  {
    id: "cakes",
    art: "cake",
    label: "কেক",
    blurb: "জন্মদিন, বিয়ে আর যেকোনো আনন্দের কেক",
    intro: "মুসুফির কেক প্রতিদিন সকালে আমাদের নিজেদের রান্নাঘরে তৈরি হয়: নরম স্পঞ্জ, আসল মাখন আর তাজা ক্রিম দিয়ে। চকলেট, ভ্যানিলা, ব্ল্যাক ফরেস্ট আর রেড ভেলভেট পাওয়া যায়। কেকের ওপর নাম বা শুভেচ্ছা লিখে দিই। ঢাকার ভেতরে ডেলিভারি, অথবা দোকান থেকে নিয়ে যান।",
    factsTitle: "কেকের তথ্য",
    zones: ["dhaka"],
    policy: "শুধু ঢাকার ভেতরে বা দোকান থেকে · অন্তত ৬ ঘণ্টা আগে অর্ডার",
    faq: [
      { q: "কেকের ওপর নাম লেখা যায়?", a: "হ্যাঁ। অর্ডার নিশ্চিত করার ফোনে কী লিখতে হবে বলুন, বিনা খরচে লিখে দেব।" },
      { q: "কত আগে অর্ডার করতে হয়?", a: "সাধারণ কেক অন্তত ৬ ঘণ্টা আগে। বড় বা বিশেষ ডিজাইনের কেক ১ দিন আগে অর্ডার করুন।" },
      { q: "কেক কতক্ষণ ভালো থাকে?", a: "ক্রিমের কেক ফ্রিজে ২ দিন। ফ্রিজ থেকে বের করে ১৫ মিনিট রেখে খেলে স্বাদ সবচেয়ে ভালো লাগে।" },
    ],
  },
  {
    id: "cookies",
    art: "cookie",
    label: "কুকিজ ও ড্রাই কেক",
    blurb: "চায়ের সাথে, সারা দেশে পাঠানো যায়",
    intro: "বাটার কুকিজ, নানখাটাই আর ড্রাই কেক এয়ারটাইট বয়ামে প্যাক করা হয়, তাই সারা বাংলাদেশে পাঠানো যায়। উপহার দেওয়ার জন্যও ভালো।",
    factsTitle: "পণ্যের তথ্য",
    zones: ["dhaka", "outside"],
    policy: "সারা দেশে ডেলিভারি · ভাঙা পেলে বদলে দিই",
    faq: [
      { q: "কুকিজ কতদিন ভালো থাকে?", a: "বয়ামের মুখ বন্ধ রাখলে ১ মাস মচমচে থাকে।" },
    ],
  },

];

/** Illustration used until real photos exist. */
export type Art =
  | "bread" | "bun" | "doi" | "cake" | "cupcake" | "cookie" | "croissant" | "mishti" | "kalojam" | "sandesh"
  // Earlier product line; kept so older products still draw.
  | "bottle" | "jar" | "ghee" | "pickle" | "gur" | "muri" | "fish" | "prawn" | "stem";

/** Names of the illustrations, for the admin pickers. */
export const artLabels: Record<Art, string> = {
  doi: "দই (মাটির হাঁড়ি)", bun: "বান", cake: "কেক", cupcake: "কাপকেক", cookie: "কুকিজ", bread: "পাউরুটি", croissant: "ক্রোয়াসাঁ / পেস্ট্রি", mishti: "রসগোল্লা / রসমালাই", kalojam: "কালোজাম / গুলাব জামুন", sandesh: "সন্দেশ", bottle: "বোতল", jar: "বয়াম", ghee: "ঘি", pickle: "আচার", gur: "গুড়", muri: "মুড়ি", fish: "মাছ", prawn: "চিংড়ি", stem: "কাণ্ড (চুইঝাল)",
};

/**
 * One product picture. `src` is a real photo in /public (e.g. "/products/bhetki-1.jpg").
 * Without `src`, the slot shows the illustration (`art`) or a "photo coming" box.
 */
export type ProductImage = {
  src?: string;
  alt: string;
  caption: string;
  art?: Art;
  /** Close-up framing for the illustration fallback. */
  closeUp?: boolean;
};

export type Variant = {
  /** Database id (absent in the starter catalogue). */
  id?: number;
  label: string; // "১ লিটার", "কাটা ও ধোয়া, ১ কেজি"
  price: number; // taka
  compareAt?: number; // old price, only when there is a real discount
  /** Units in stock; undefined = not tracked (always orderable). */
  stock?: number;
};

export type Product = {
  /** Database id (absent in the starter catalogue). */
  id?: number;
  slug: string;
  name: string;
  short: string; // shown on cards
  category: CategoryId;
  art?: Art;
  badge?: string;
  variants: Variant[];
  defaultVariant: number;
  /** One- or two-sentence direct answer: what it is, where from, what for. */
  summary: string;
  origin: string;
  facts: { label: string; value: string }[];
  /** Question-led sections for the product page (GEO). */
  sections: { q: string; a: string }[];
  faq: { q: string; a: string }[];
  related: string[];
  /** Food only: how it tastes and feels to eat. Leave out for non-food items. */
  taste?: Taste;
  /** Product photos in display order. When empty, a default photo checklist is shown. */
  images?: ProductImage[];
  metaTitle?: string;
  metaDescription?: string;
  /** Last change (ISO time), from the database; absent in the starter catalogue. */
  updatedAt?: string;
};

export type TasteKey = "sweet" | "creamy" | "crunchy" | "sour" | "spicy" | "pungent" | "bitter" | "salty";
export const tasteLabels: Record<TasteKey, string> = {
  sweet: "মিষ্টি",
  creamy: "ক্রিমি",
  crunchy: "মচমচে",
  sour: "টক",
  spicy: "ঝাল",
  pungent: "ঝাঁঝ",
  bitter: "তিতকুটে",
  salty: "নোনতা",
};
export type Taste = {
  /** One line shown on cards. */
  oneLine: string;
  /** 1 (barely) to 5 (very strong). List only what matters for this product. */
  levels: Partial<Record<TasteKey, 1 | 2 | 3 | 4 | 5>>;
  texture: string;
  aroma: string;
  bestWith: string[];
};

const KITCHEN = "মুসুফির নিজস্ব রান্নাঘর, [এলাকা]";
/** Every product is 100% halal; shown in each product's facts table. */
const HALAL = { label: "হালাল", value: "১০০% হালাল উপকরণ" };

export const products: Product[] = [
  {
    slug: "milk-bread",
    name: "মিল্ক ব্রেড",
    short: "তুলতুলে নরম, সকালের নাস্তায়",
    category: "bakery",
    art: "bread",
    badge: "সবচেয়ে প্রিয়",
    variants: [
      { label: "ছোট (৩৫০ গ্রাম)", price: 80 },
      { label: "বড় (৭০০ গ্রাম)", price: 150 },
    ],
    defaultVariant: 0,
    summary: "দুধ আর মাখন দিয়ে তৈরি নরম পাউরুটি। কোনো প্রিজারভেটিভ নেই, প্রতিদিন ভোরে সেঁকা।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, দুধ, মাখন, চিনি, ইস্ট, লবণ" },
      { label: "প্রিজারভেটিভ", value: "নেই" },
      { label: "ভালো থাকে", value: "২–৩ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "হাতে চাপ দিলে আবার ফুলে ওঠে এমন নরম। হালকা মিষ্টি দুধের স্বাদ, টোস্ট করলে বাইরে মচমচে হয়।" }],
    faq: [],
    related: ["brown-bread", "butter-bun", "butter-croissant", "mishti-doi"],
    taste: { oneLine: "তুলতুলে নরম, হালকা দুধের মিষ্টি", levels: { sweet: 1, creamy: 2 }, texture: "তুলোর মতো নরম, পাতলা সোনালি খোসা", aroma: "সদ্য সেঁকা রুটির ঘ্রাণ", bestWith: ["মাখন ও জেলি", "ডিম ভাজা", "চা"] },
  },
  {
    slug: "brown-bread",
    name: "আটার ব্রাউন ব্রেড",
    short: "লাল আটা, আঁশে ভরা",
    category: "bakery",
    art: "bread",
    variants: [
      { label: "ছোট (৩৫০ গ্রাম)", price: 100 },
      { label: "বড় (৭০০ গ্রাম)", price: 190 },
    ],
    defaultVariant: 0,
    summary: "লাল আটা দিয়ে তৈরি নরম ব্রাউন ব্রেড, ময়দা কম। আঁশ বেশি, তাই পেট ভরা থাকে অনেকক্ষণ। প্রতিদিন ভোরে সেঁকা, কোনো প্রিজারভেটিভ নেই।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "লাল আটা, ময়দা, দুধ, মাখন, অল্প চিনি, ইস্ট, লবণ" },
      { label: "প্রিজারভেটিভ", value: "নেই" },
      { label: "ভালো থাকে", value: "২–৩ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "নরম, তবে সাদা পাউরুটির চেয়ে একটু ঘন আর আটার হালকা বাদামি স্বাদ। টোস্ট করলে বাদামের মতো ঘ্রাণ আসে।" }],
    faq: [{ q: "ডায়াবেটিস থাকলে খাওয়া যাবে?", a: "এতে চিনি খুব কম আর আটা বেশি, তবে পরিমাণ নিয়ে আপনার ডাক্তারের পরামর্শ নিন।" }],
    related: ["milk-bread", "butter-bun", "tok-doi"],
    taste: { oneLine: "নরম, আটার হালকা বাদামি স্বাদ", levels: { sweet: 1, crunchy: 1 }, texture: "নরম, একটু ঘন", aroma: "সেঁকা আটার ঘ্রাণ", bestWith: ["ডিম পোচ", "মাখন", "চা"] },
  },
  {
    slug: "butter-bun",
    name: "বাটার বান",
    short: "গোল নরম বান, ওপরে তিল",
    category: "bakery",
    art: "bun",
    variants: [
      { label: "৪টির প্যাক", price: 80 },
      { label: "৮টির প্যাক", price: 150 },
    ],
    defaultVariant: 0,
    summary: "মাখন আর দুধ দিয়ে তৈরি ছোট গোল বান, ওপরে তিল ছড়ানো। স্কুলের টিফিন, সকালের নাস্তা বা বার্গার বানাতে।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, দুধ, মাখন, চিনি, ইস্ট, তিল" },
      { label: "ভালো থাকে", value: "২ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "তুলোর মতো নরম, ওপরটা মাখনে চকচকে আর হালকা মিষ্টি। তিলের হালকা ভাজা ঘ্রাণ।" }],
    faq: [],
    related: ["milk-bread", "brown-bread", "chicken-patties"],
    taste: { oneLine: "তুলতুলে নরম, মাখনের হালকা মিষ্টি", levels: { sweet: 2, creamy: 2 }, texture: "তুলোর মতো নরম", aroma: "মাখন আর ভাজা তিল", bestWith: ["জেলি", "চা", "বার্গার"] },
  },
  {
    slug: "butter-croissant",
    name: "বাটার ক্রোয়াসাঁ",
    short: "মাখনের পরতে পরতে, বাইরে মচমচে",
    category: "bakery",
    art: "croissant",
    variants: [
      { label: "১টি", price: 90 },
      { label: "৪টির প্যাক", price: 340 },
    ],
    defaultVariant: 0,
    summary: "আসল মাখন দিয়ে ভাঁজে ভাঁজে তৈরি ক্রোয়াসাঁ। বাইরে সোনালি মচমচে, ভেতরে মৌচাকের মতো হালকা আর নরম। প্রতিদিন সকালে তাজা।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, আসল মাখন, দুধ, ইস্ট" },
      { label: "তৈরি", value: "প্রতিদিন সকাল ৮টার মধ্যে" },
      { label: "ভালো থাকে", value: "সেদিন খেলে সবচেয়ে ভালো" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "কামড় দিলে মচমচে পরত ভেঙে পড়ে, ভেতরে মাখনের নরম, হালকা স্তর। ৫ মিনিট ওভেনে গরম করলে আবার সদ্য তৈরির মতো লাগে।" }],
    faq: [],
    related: ["milk-bread", "chicken-patties", "butter-cookies"],
    taste: { oneLine: "মাখনের ঘ্রাণ, মচমচে পরত", levels: { crunchy: 4, creamy: 3, sweet: 1 }, texture: "বাইরে মচমচে, ভেতরে হালকা নরম পরত", aroma: "সদ্য সেঁকা মাখনের ঘ্রাণ", bestWith: ["কফি", "চা", "জ্যাম"] },
  },
  {
    slug: "chicken-patties",
    name: "চিকেন প্যাটিস",
    short: "মশলাদার চিকেন, ফ্লেকি পেস্ট্রি",
    category: "bakery",
    art: "croissant",
    variants: [
      { label: "১টি", price: 60 },
      { label: "৬টির প্যাক", price: 340 },
    ],
    defaultVariant: 0,
    summary: "পরতের পেস্ট্রির ভেতরে হালকা মশলায় রান্না করা চিকেনের পুর। বিকেলের চায়ের সাথে দারুণ।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, মাখন, হালাল মুরগির মাংস, পেঁয়াজ, মশলা" },
      { label: "তৈরি", value: "প্রতিদিন বিকেল ৪টায়" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "মচমচে পেস্ট্রির পরে রসালো, হালকা ঝাল চিকেন। গরম গরম খেতে সবচেয়ে মজা।" }],
    faq: [],
    related: ["butter-croissant", "milk-bread"],
    taste: { oneLine: "মচমচে পেস্ট্রি, রসালো ঝাল চিকেন", levels: { crunchy: 4, spicy: 2, salty: 2 }, texture: "ফ্লেকি পেস্ট্রি, নরম রসালো পুর", aroma: "সেঁকা মাখন আর মশলার ঘ্রাণ", bestWith: ["দুধ চা", "টমেটো সস"] },
  },
  {
    slug: "mishti-doi",
    name: "মাটির হাঁড়ির মিষ্টি দই",
    short: "ঘন, ক্যারামেল রঙের, মাটির হাঁড়িতে জমানো",
    category: "sweets",
    art: "doi",
    badge: "আমাদের বিশেষ",
    variants: [
      { label: "৫০০ গ্রাম হাঁড়ি", price: 180 },
      { label: "১ কেজি হাঁড়ি", price: 340 },
      { label: "২ কেজি হাঁড়ি", price: 660, compareAt: 680 },
    ],
    defaultVariant: 1,
    summary: "খাঁটি গরুর দুধ ধীরে জ্বাল দিয়ে ঘন করে, হালকা পোড়া চিনির ক্যারামেলে মাটির হাঁড়িতে জমানো মিষ্টি দই। চামচ উল্টে দিলেও পড়ে না, এত ঘন।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "গরুর দুধ, চিনি, দইয়ের বীজ। আর কিছু নয়" },
      { label: "জমানো", value: "মাটির হাঁড়িতে, প্রতিদিন" },
      { label: "ভালো থাকে", value: "ফ্রিজে ৩–৪ দিন" },
      HALAL,
    ],
    sections: [
      { q: "খেতে কেমন লাগে?", a: "ঠান্ডা, ঘন আর মোলায়েম। প্রথমে দুধের মিষ্টি, তারপর হালকা ক্যারামেলের ঘ্রাণ আর শেষে দইয়ের অল্প টক ভাব, যা মিষ্টিকে ভারী হতে দেয় না।" },
      { q: "মাটির হাঁড়িতে কেন?", a: "মাটির হাঁড়ি বাড়তি পানি শুষে নেয়, তাই দই আরও ঘন হয় আর মাটির হালকা সোঁদা ঘ্রাণ আসে।" },
    ],
    faq: [{ q: "হাঁড়ি কি ফেরত দিতে হয়?", a: "না, হাঁড়ি আপনার।" }],
    related: ["tok-doi", "rasgulla", "rasmalai"],
    taste: { oneLine: "ঘন, ঠান্ডা, ক্যারামেলের মিষ্টি", levels: { sweet: 4, creamy: 5, sour: 1 }, texture: "খুব ঘন, মোলায়েম, চামচে কেটে ওঠে", aroma: "জ্বাল দেওয়া দুধ আর ক্যারামেল", bestWith: ["দুপুরের খাবারের পর", "বিরিয়ানি", "অতিথি আপ্যায়ন"] },
  },
  {
    slug: "tok-doi",
    name: "টক দই",
    short: "চিনি ছাড়া, রান্না আর লাচ্ছির জন্য",
    category: "sweets",
    art: "doi",
    variants: [
      { label: "৫০০ গ্রাম", price: 120 },
      { label: "১ কেজি", price: 220 },
    ],
    defaultVariant: 0,
    summary: "শুধু গরুর দুধ আর দইয়ের বীজ দিয়ে জমানো টক দই, চিনি ছাড়া। ঘন আর মসৃণ। বোরহানি, লাচ্ছি, রায়তা বা রান্নায়।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "গরুর দুধ, দইয়ের বীজ" },
      { label: "চিনি", value: "নেই" },
      { label: "ভালো থাকে", value: "ফ্রিজে ৪–৫ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "পরিষ্কার, সতেজ টক, মুখে মসৃণ আর ঠান্ডা। দুধের ঘন ভাব থাকে, পানি ছাড়ে না।" }],
    faq: [],
    related: ["mishti-doi", "brown-bread"],
    taste: { oneLine: "সতেজ টক, ঘন আর মসৃণ", levels: { sour: 4, creamy: 3 }, texture: "ঘন, মসৃণ", aroma: "তাজা দুধের হালকা টক ঘ্রাণ", bestWith: ["বোরহানি", "লাচ্ছি", "রায়তা", "বিরিয়ানি"] },
  },
  {
    slug: "rasgulla",
    name: "স্পঞ্জ রসগোল্লা",
    short: "খাঁটি ছানার, হালকা রস",
    category: "sweets",
    art: "mishti",
    badge: "প্রতিদিন তাজা",
    variants: [
      { label: "৫০০ গ্রাম (প্রায় ১০টি)", price: 220 },
      { label: "১ কেজি (প্রায় ২০টি)", price: 420 },
    ],
    defaultVariant: 1,
    summary: "খাঁটি গরুর দুধের ছানায় তৈরি সাদা স্পঞ্জ রসগোল্লা। চাপ দিলে রস বেরিয়ে আসে, মুখে দিলেই গলে যায়। রস হালকা, তাই দুটো খেলেও ভারী লাগে না।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "গরুর দুধের ছানা, চিনি, এলাচ" },
      { label: "তৈরি", value: "প্রতিদিন সকালে" },
      { label: "ভালো থাকে", value: "ফ্রিজে ৩–৪ দিন" },
      { label: "প্যাকিং", value: "রসসহ লিক-প্রুফ বাক্স" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "তুলোর মতো হালকা আর রসে ভরা। কামড় দিলে ঠান্ডা মিষ্টি রস মুখ ভরে যায়, সাথে এলাচের হালকা ঘ্রাণ।" }],
    faq: [{ q: "ঠান্ডা না গরম খাব?", a: "ফ্রিজে ঠান্ডা করে খেতে সবচেয়ে ভালো। শীতে হালকা গরম রসেও মজা।" }],
    related: ["mishti-doi", "rasmalai", "kalojam"],
    taste: { oneLine: "তুলোর মতো নরম, রসে ভরা", levels: { sweet: 4, creamy: 2 }, texture: "স্পঞ্জের মতো নরম, চাপ দিলে রস বের হয়", aroma: "দুধ আর এলাচের হালকা ঘ্রাণ", bestWith: ["দুপুরের খাবারের পর", "অতিথি আপ্যায়ন"] },
  },
  {
    slug: "rasmalai",
    name: "রসমালাই",
    short: "ঘন ক্ষীরে ডোবানো, পেস্তা কুচি",
    category: "sweets",
    art: "mishti",
    variants: [
      { label: "৫০০ গ্রাম", price: 340 },
      { label: "১ কেজি", price: 650 },
    ],
    defaultVariant: 0,
    summary: "ছোট নরম ছানার বড়া ঘন, ঠান্ডা ক্ষীরে ডোবানো, ওপরে পেস্তা আর জাফরানের ছোঁয়া। কুমিল্লার ধাঁচে তৈরি।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ছানা, জ্বাল দেওয়া ঘন দুধ, চিনি, পেস্তা, এলাচ" },
      { label: "ভালো থাকে", value: "ফ্রিজে ২–৩ দিন" },
      { label: "প্যাকিং", value: "ক্ষীরসহ সিল করা বাক্স" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "দুধের ঘন, ক্রিমি স্বাদ। ছানার বড়া এত নরম যে চামচেই ভেঙে যায়, আর ক্ষীরে এলাচ-পেস্তার ঘ্রাণ।" }],
    faq: [],
    related: ["rasgulla", "sandesh", "kalojam"],
    taste: { oneLine: "ঘন দুধের ক্রিমি স্বাদ, এলাচের ঘ্রাণ", levels: { sweet: 3, creamy: 5 }, texture: "চামচে ভাঙা নরম বড়া, ঘন ঠান্ডা ক্ষীর", aroma: "এলাচ, জাফরান আর জ্বাল দেওয়া দুধ", bestWith: ["ঠান্ডা করে", "ঈদ ও অনুষ্ঠান"] },
  },
  {
    slug: "kalojam",
    name: "কালোজাম",
    short: "বাইরে কালচে, ভেতরে রসালো",
    category: "sweets",
    art: "kalojam",
    variants: [
      { label: "৫০০ গ্রাম", price: 240 },
      { label: "১ কেজি", price: 450 },
    ],
    defaultVariant: 1,
    summary: "ঘিয়ে ধীরে ভাজা কালোজাম: বাইরে কালচে বাদামি স্তর, ভেতরে নরম আর রসে ভেজা। মাওয়া আর ছানার মিশ্রণে তৈরি।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ছানা, মাওয়া, ময়দা, ঘি, চিনির রস" },
      { label: "ভালো থাকে", value: "ফ্রিজে ৪–৫ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "ওপরের স্তরে ঘিয়ে ভাজার হালকা ক্যারামেল স্বাদ, ভেতরটা নরম দানাদার আর রসে ভেজা।" }],
    faq: [],
    related: ["rasgulla", "rasmalai", "sandesh"],
    taste: { oneLine: "ঘিয়ে ভাজা ক্যারামেল, ভেতরে রস", levels: { sweet: 5, creamy: 3 }, texture: "বাইরে হালকা দৃঢ়, ভেতরে নরম দানাদার", aroma: "ঘি আর পোড়া চিনির ঘ্রাণ", bestWith: ["চা", "অতিথি আপ্যায়ন"] },
  },
  {
    slug: "sandesh",
    name: "কাঁচাগোল্লা সন্দেশ",
    short: "নরম ছানা, পেস্তা ছড়ানো",
    category: "sweets",
    art: "sandesh",
    variants: [
      { label: "৫০০ গ্রাম", price: 380 },
      { label: "১ কেজি", price: 720 },
    ],
    defaultVariant: 0,
    summary: "অল্প আঁচে পাক দেওয়া নরম ছানার সন্দেশ, ওপরে পেস্তা কুচি। মিষ্টি কম, দুধের স্বাদ বেশি।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ছানা, চিনি, এলাচ, পেস্তা" },
      { label: "ভালো থাকে", value: "ফ্রিজে ২ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "মুখে দিলে মোলায়েম দানাদার ছানা গলে যায়। মিষ্টি হালকা, তাই যারা বেশি মিষ্টি পছন্দ করেন না তাদের প্রিয়।" }],
    faq: [],
    related: ["rasmalai", "rasgulla", "kalojam"],
    taste: { oneLine: "কম মিষ্টি, দুধের মোলায়েম স্বাদ", levels: { sweet: 2, creamy: 4 }, texture: "নরম, মোলায়েম দানাদার", aroma: "তাজা ছানা আর এলাচ", bestWith: ["চা", "পূজা ও অনুষ্ঠান"] },
  },
  {
    slug: "chocolate-fudge-cake",
    name: "চকলেট ফাজ কেক",
    short: "তিন স্তরের চকলেট, গলানো গানাশ",
    category: "cakes",
    art: "cake",
    variants: [
      { label: "১ পাউন্ড (৪৫০ গ্রাম)", price: 650 },
      { label: "২ পাউন্ড (৯০০ গ্রাম)", price: 1250, compareAt: 1300 },
      { label: "৩ পাউন্ড (১.৩৫ কেজি)", price: 1800 },
    ],
    defaultVariant: 1,
    summary: "নরম চকলেট স্পঞ্জের তিনটি স্তর, মাঝে আর ওপরে গলানো চকলেট গানাশ। প্রতিটি কামড়ে গাঢ় কোকোর স্বাদ, তবে অতিরিক্ত মিষ্টি নয়। জন্মদিনের জন্য আদর্শ।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, ডিম, আসল মাখন, কোকো, ডার্ক চকলেট, ক্রিম, চিনি" },
      { label: "স্তর", value: "৩ স্তর স্পঞ্জ, ২ স্তর গানাশ" },
      { label: "তৈরি", value: "অর্ডারের দিন সকালে" },
      { label: "ভালো থাকে", value: "ফ্রিজে ২ দিন" },
      { label: "কতজনের জন্য", value: "১ পাউন্ডে ৬–৮ টুকরো" },
      HALAL,
    ],
    sections: [
      { q: "খেতে কেমন লাগে?", a: "প্রথমে নরম, ভেজা ভেজা স্পঞ্জ, তারপর মুখে গলে যাওয়া ঘন চকলেট। ডার্ক চকলেটের হালকা তিতকুটে ভাব মিষ্টিকে ভারসাম্য দেয়, তাই এক টুকরো শেষ করে আরেকটা খেতে ইচ্ছে করে।" },
      { q: "কেকে নাম বা শুভেচ্ছা লেখা যায়?", a: "হ্যাঁ, বিনা খরচে। অর্ডার নিশ্চিত করার ফোনে লেখাটি বলে দিন।" },
    ],
    faq: [{ q: "ডিম ছাড়া বানানো যায়?", a: "হ্যাঁ, ১ দিন আগে অর্ডার করলে ডিম ছাড়া বানিয়ে দিই। ফোনে জানান।" }],
    related: ["red-velvet-cupcake", "black-forest-cake", "butter-cookies"],
    taste: { oneLine: "গাঢ় চকলেট, মুখে গলে যায়", levels: { sweet: 3, creamy: 5, bitter: 2 }, texture: "ভেজা নরম স্পঞ্জ, মসৃণ ঘন গানাশ", aroma: "সদ্য গলানো চকলেট আর মাখনের ঘ্রাণ", bestWith: ["ঠান্ডা দুধ", "কফি", "ভ্যানিলা আইসক্রিম"] },
  },
  {
    slug: "black-forest-cake",
    name: "ব্ল্যাক ফরেস্ট কেক",
    short: "চকলেট, হুইপড ক্রিম আর চেরি",
    category: "cakes",
    art: "cake",
    variants: [
      { label: "১ পাউন্ড (৪৫০ গ্রাম)", price: 600 },
      { label: "২ পাউন্ড (৯০০ গ্রাম)", price: 1150 },
    ],
    defaultVariant: 0,
    summary: "চকলেট স্পঞ্জ, হালকা ফেনার মতো হুইপড ক্রিম আর টক-মিষ্টি চেরি, ওপরে চকলেট কুচি। হালকা আর ঠান্ডা, গরমের দিনে খেতে দারুণ।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "চকলেট স্পঞ্জ, হুইপড ক্রিম, চেরি, চকলেট কুচি" },
      { label: "তৈরি", value: "অর্ডারের দিন সকালে" },
      { label: "ভালো থাকে", value: "ফ্রিজে ২ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "চকলেটের নরম স্তরের মাঝে ঠান্ডা ক্রিম আর রসালো চেরি। চেরির হালকা টক ভাব ক্রিমের মিষ্টিকে সতেজ রাখে।" }],
    faq: [],
    related: ["chocolate-fudge-cake", "red-velvet-cupcake", "rasmalai"],
    taste: { oneLine: "হালকা ক্রিম, টক-মিষ্টি চেরি", levels: { sweet: 3, creamy: 4, sour: 1 }, texture: "ফেনার মতো হালকা ক্রিম, তুলতুলে স্পঞ্জ", aroma: "চকলেট আর চেরির মিষ্টি ঘ্রাণ", bestWith: ["চা", "কফি"] },
  },
  {
    slug: "red-velvet-cupcake",
    name: "রেড ভেলভেট কাপকেক",
    short: "ক্রিম চিজ ফ্রস্টিং, একজনের মাপে",
    category: "cakes",
    art: "cupcake",
    badge: "নতুন",
    variants: [
      { label: "১টি", price: 120 },
      { label: "৬টির বাক্স", price: 650, compareAt: 720 },
      { label: "১২টির বাক্স", price: 1250, compareAt: 1440 },
    ],
    defaultVariant: 1,
    summary: "মখমলের মতো নরম লাল কাপকেক, ওপরে ঘন ক্রিম চিজ ফ্রস্টিং। হালকা কোকো আর ভ্যানিলার স্বাদ, অফিস বা বন্ধুদের সাথে ভাগ করে খাওয়ার জন্য বাক্সে পাওয়া যায়।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, বাটারমিল্ক, কোকো, ক্রিম চিজ, মাখন" },
      { label: "ওজন", value: "প্রতিটি প্রায় ৮০ গ্রাম" },
      { label: "ভালো থাকে", value: "ফ্রিজে ২ দিন" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "কেক অংশটা খুব নরম আর একটু ভেজা ভেজা। ক্রিম চিজের ফ্রস্টিং হালকা নোনতা-টক, তাই মিষ্টি বেশি লাগে না।" }],
    faq: [],
    related: ["chocolate-fudge-cake", "butter-cookies", "black-forest-cake"],
    taste: { oneLine: "মখমলের মতো নরম, ক্রিম চিজের হালকা টক", levels: { sweet: 3, creamy: 4, sour: 1 }, texture: "মখমলের মতো নরম কেক, ঘন মসৃণ ফ্রস্টিং", aroma: "ভ্যানিলা আর হালকা কোকো", bestWith: ["কফি", "ঠান্ডা দুধ"] },
  },
  {
    slug: "butter-cookies",
    name: "বাটার কুকিজ",
    short: "মুখে দিলে গলে যায়",
    category: "cookies",
    art: "cookie",
    badge: "উপহারের জন্য",
    variants: [
      { label: "২৫০ গ্রাম বয়াম", price: 250 },
      { label: "৫০০ গ্রাম বয়াম", price: 480 },
    ],
    defaultVariant: 0,
    summary: "আসল মাখনের কুকিজ, ধীরে সেঁকা। বাইরে হালকা মচমচে, মুখে দিলে গলে যায়। এয়ারটাইট বয়ামে সারা দেশে পাঠানো যায়।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, আসল মাখন, চিনি, ভ্যানিলা" },
      { label: "ভালো থাকে", value: "মুখ বন্ধ বয়ামে ১ মাস" },
      { label: "প্যাকিং", value: "এয়ারটাইট বয়াম, বাবল র‍্যাপে মোড়া" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "প্রথম কামড়ে হালকা মচমচে, তারপর মুখে মাখনের মতো গলে যায়। চায়ে ডুবিয়ে খেলেও ভেঙে পড়ে না।" }],
    faq: [],
    related: ["nankhatai", "chocolate-fudge-cake", "butter-croissant"],
    taste: { oneLine: "মাখনের, মুখে গলে যায়", levels: { sweet: 3, crunchy: 3, creamy: 3 }, texture: "হালকা মচমচে, তারপর গলে যায়", aroma: "সেঁকা মাখন আর ভ্যানিলা", bestWith: ["চা", "কফি", "দুধ"] },
  },
  {
    slug: "nankhatai",
    name: "ঘিয়ের নানখাটাই",
    short: "এলাচ-ঘিয়ের ঘ্রাণ, চায়ের সাথী",
    category: "cookies",
    art: "cookie",
    variants: [
      { label: "৪০০ গ্রাম বয়াম", price: 300 },
    ],
    defaultVariant: 0,
    summary: "ঘি, বেসন আর এলাচ দিয়ে তৈরি পুরোনো দিনের নানখাটাই। ভঙ্গুর আর ঝুরঝুরে, চায়ের সাথে সেরা।",
    origin: KITCHEN,
    facts: [
      { label: "উপাদান", value: "ময়দা, বেসন, ঘি, চিনি, এলাচ, পেস্তা" },
      { label: "ভালো থাকে", value: "মুখ বন্ধ বয়ামে ১ মাস" },
      HALAL,
    ],
    sections: [{ q: "খেতে কেমন লাগে?", a: "কামড়ে ঝুরঝুরে ভেঙে যায়, মুখে ঘি আর এলাচের উষ্ণ ঘ্রাণ ছড়িয়ে পড়ে।" }],
    faq: [],
    related: ["butter-cookies", "sandesh"],
    taste: { oneLine: "ঝুরঝুরে, ঘি আর এলাচের ঘ্রাণ", levels: { sweet: 3, crunchy: 3 }, texture: "ভঙ্গুর, ঝুরঝুরে", aroma: "ঘি আর এলাচ", bestWith: ["দুধ চা", "অতিথি আপ্যায়ন"] },
  },

];

/**
 * Pictures for the gallery. Until the owner adds real photos, each product
 * gets the four shots a buyer needs, with captions saying what to photograph.
 */
export function imagesFor(p: Product): ProductImage[] {
  if (p.images && p.images.length > 0) return p.images;
  return [
    { alt: p.name, caption: "পুরো পণ্য", art: p.art },
    { alt: `${p.name}, কাছ থেকে`, caption: "কাছ থেকে", art: p.art, closeUp: true },
    { alt: `${p.name}, আকার বোঝাতে হাতে নিয়ে`, caption: "আকার" },
    { alt: `${p.name}, প্যাকিং`, caption: "প্যাকিং" },
  ];
}

export function getProduct(slug: string): Product | undefined {
  return products.find((p) => p.slug === slug);
}

export function getCategory(id: CategoryId): CategoryInfo {
  return categories.find((c) => c.id === id)!;
}

export function categoryLabel(id: CategoryId): string {
  return getCategory(id).label;
}

export function productsIn(id: CategoryId): Product[] {
  return products.filter((p) => p.category === id);
}

/** Lightweight card data that is safe to pass to client components. */
export type CardProduct = Pick<Product, "slug" | "name" | "short" | "category" | "art" | "badge" | "variants" | "defaultVariant"> & {
  tasteLine?: string;
  /** Taste levels, for the home page taste finder. */
  tasteLevels?: Taste["levels"];
  image?: string;
};

export function toCard(p: Product): CardProduct {
  const { slug, name, short, category, art, badge, variants, defaultVariant } = p;
  return { slug, name, short, category, art, badge, variants, defaultVariant, tasteLine: p.taste?.oneLine, tasteLevels: p.taste?.levels, image: p.images?.[0]?.src };
}
