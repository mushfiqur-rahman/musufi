// Business details in one place. Everything marked TODO is a placeholder
// the owner must replace before launch.
export const site = {
  name: "মুসুফি",
  nameLatin: "Musufi",
  tagline: "প্রতিদিন তাজা · ১০০% হালাল",
  slogan: "প্রতিদিন তাজা, ভালোবাসায় তৈরি",
  url: "https://musufi.com",
  /** Official Facebook page (footer link, structured-data "sameAs", llms.txt). */
  facebook: "https://www.facebook.com/profile.php?id=61596836403536",
  description:
    "মুসুফি একটি বেকারি ও মিষ্টির দোকান: প্রতিদিন ভোরে সেঁকা পাউরুটি, মাটির হাঁড়ির মিষ্টি দই ও টক দই, সাথে মিষ্টি, কেক আর কুকিজ। সব খাবার ১০০% হালাল, নিজেদের রান্নাঘরে তৈরি। অনলাইনে অর্ডার করে ঘরে ডেলিভারি নিন অথবা দোকান থেকে নিয়ে যান।",
  phone: "01700000000", // TODO: real number
  whatsapp: "8801700000000", // TODO: real WhatsApp number, country code, no +
  district: "[জেলা]", // TODO
  address: "[ঠিকানা]", // TODO
  hours: "সকাল ৮টা থেকে রাত ১০টা",
  founder: "[প্রতিষ্ঠাতার নাম]", // TODO
  delivery: {
    dhaka: { label: "ঢাকার ভেতরে", fee: 60, days: "১–২ দিন" },
    outside: { label: "ঢাকার বাইরে", fee: 120, days: "২–৩ দিন" },
  },
  payments: ["ক্যাশ অন ডেলিভারি", "বিকাশ", "নগদ"],
} as const;

export type DeliveryZone = keyof typeof site.delivery;

const BN_DIGITS = "০১২৩৪৫৬৭৮৯";

/** Convert Latin digits to Bangla digits. */
export function bn(value: number | string): string {
  return String(value).replace(/\d/g, (d) => BN_DIGITS[Number(d)]);
}

/** Format taka, e.g. 1650 -> "৳১,৬৫০". */
export function taka(amount: number): string {
  return "৳" + bn(amount.toLocaleString("en-IN"));
}

export function whatsappLink(text?: string): string {
  const base = `https://wa.me/${site.whatsapp}`;
  return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

export const phoneDisplay = bn(site.phone.replace(/^(\d{5})(\d+)$/, "$1-$2"));
