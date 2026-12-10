"use client";

// Home page "what do you feel like eating?" picker. The customer taps a mood;
// products whose taste levels match are shown, strongest match first, each
// with its price and an add-to-cart button, so a craving turns into an order.

import { useState } from "react";
import type { CardProduct, TasteKey } from "@/lib/products";
import { ProductCard } from "./product-shelf";

type Mood = { id: string; emoji: string; label: string; hint: string; score: (l: Partial<Record<TasteKey, number>>) => number };

const MOODS: Mood[] = [
  { id: "creamy", emoji: "🍰", label: "ক্রিমি, মুখে গলে যায়", hint: "দুধ, ক্রিম আর চকলেটের নরম স্বাদ", score: (l) => ((l.creamy ?? 0) >= 4 ? l.creamy! : 0) },
  { id: "sweet", emoji: "🍬", label: "খুব মিষ্টি চাই", hint: "রসে ভরা, মন ভালো করা মিষ্টি", score: (l) => ((l.sweet ?? 0) >= 4 ? l.sweet! : 0) },
  { id: "light", emoji: "🌿", label: "কম মিষ্টি", hint: "হালকা মিষ্টি, ভারী লাগবে না", score: (l) => (l.sweet !== undefined && l.sweet <= 2 && !l.spicy && !l.salty ? 6 - l.sweet : 0) },
  { id: "sour", emoji: "🥛", label: "টক, সতেজ", hint: "চিনি ছাড়া, ঠান্ডা আর হালকা", score: (l) => ((l.sour ?? 0) >= 3 ? l.sour! : 0) },
  { id: "crunchy", emoji: "🍪", label: "মচমচে কিছু", hint: "চায়ের সাথে কুড়মুড়ে", score: (l) => ((l.crunchy ?? 0) >= 3 ? l.crunchy! : 0) },
  { id: "savoury", emoji: "🥐", label: "নোনতা / ঝাল", hint: "বিকেলের নাস্তায়", score: (l) => (l.spicy ?? 0) + (l.salty ?? 0) },
];

export function TasteFinder({ items }: { items: CardProduct[] }) {
  // Only offer moods that at least one product matches.
  const moods = MOODS.filter((m) => items.some((p) => p.tasteLevels && m.score(p.tasteLevels) > 0));
  const [mood, setMood] = useState(moods[0]?.id ?? "");
  if (moods.length === 0) return null;
  const m = moods.find((x) => x.id === mood) ?? moods[0];
  const shown = items
    .map((p) => ({ p, s: p.tasteLevels ? m.score(p.tasteLevels) : 0 }))
    .filter((x) => x.s > 0)
    .sort((a, b) => b.s - a.s)
    .slice(0, 4)
    .map((x) => x.p);

  return (
    <div className="taste-finder">
      <div className="moods" role="group" aria-label="কেমন স্বাদ চান?">
        {moods.map((x) => (
          <button key={x.id} type="button" className="mood" aria-pressed={x.id === m.id} onClick={() => setMood(x.id)}>
            <span className="mood-emoji" aria-hidden="true">{x.emoji}</span>
            <b>{x.label}</b>
            <small>{x.hint}</small>
          </button>
        ))}
      </div>
      <div className="grid" aria-live="polite">
        {shown.map((p) => <ProductCard key={p.slug} p={p} />)}
      </div>
    </div>
  );
}
