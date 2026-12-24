<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Digits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds products the way people type: "oil", "tel" and "তেল" all find mustard oil.
 *
 * Words come from the name, the Bangla name and the "other words" the owner enters
 * for a product or its category. The products that match the most typed words are
 * shown, so an extra word such as "price" does no harm.
 */
class ProductSearch
{
    // Letters people mix up because they sound the same. Both sides are changed, so only the match matters.
    private const SAME_SOUND = [
        'য়' => 'য়', 'ড়' => 'র', 'ড়' => 'র', 'ঢ়' => 'র', 'ঢ়' => 'র', 'ঁ' => '',
        'ী' => 'ি', 'ূ' => 'ু', 'ঈ' => 'ই', 'ঊ' => 'উ', 'শ' => 'স', 'ষ' => 'স', 'ণ' => 'ন', 'য' => 'জ',
    ];

    /** Words that say nothing about the product. "price" would otherwise look like a misspelled "rice". */
    private const EXTRA = ['price', 'dam', 'daam', 'দাম', 'koto', 'কত', 'buy', 'kinbo', 'কিনব', 'online', 'jessore', 'jashore', 'যশোর'];

    /** Limits a product query to what the visitor typed. */
    public function apply(Builder $query, string $typed): void
    {
        $products = (clone $query)->with('category')->get()
            ->mapWithKeys(fn (Product $p) => [$p->id => $this->words(implode(' ', [
                $p->name, $p->name_bn, $p->slug, $p->search_words,
                $p->category->name, $p->category->name_bn, $p->category->search_words,
            ]))]);

        $scores = [];
        $words = $this->words($typed);
        foreach (array_diff($words, $this->words(implode(' ', self::EXTRA))) ?: $words as $word) {
            foreach ($this->matching($products, $word) as $id) {
                $scores[$id] = ($scores[$id] ?? 0) + 1;
            }
        }
        $query->whereKey($scores === [] ? [] : array_keys($scores, max($scores), true));
    }

    /**
     * @param  Collection<int, list<string>>  $products
     * @return list<int>
     */
    private function matching(Collection $products, string $word): array
    {
        $find = fn (callable $same) => $products->filter(fn (array $words) => collect($words)->contains(fn (string $known) => $same($known, $word)))->keys()->all();

        // Spelling mistakes only count when nothing is spelled the way it was typed.
        return $find($this->isSame(...)) ?: $find($this->isMisspelled(...));
    }

    /** The start of a word is enough, and so is a word with an ending: "mangoes", "তেলের". */
    private function isSame(string $known, string $typed): bool
    {
        return str_starts_with($known, $typed)
            || (mb_strlen($known) >= 3 && mb_strlen($typed) - mb_strlen($known) <= 3 && str_starts_with($typed, $known));
    }

    /** One wrong letter in a word of four or more, two in a word of eight or more. */
    private function isMisspelled(string $known, string $typed): bool
    {
        return min(strlen($known), strlen($typed)) >= 4 && mb_check_encoding($known.$typed, 'ASCII')
            && levenshtein($known, $typed) <= (strlen($typed) >= 8 ? 2 : 1);
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        $text = strtr(Digits::toLatin(mb_strtolower($text)), self::SAME_SOUND);

        return array_values(array_unique(preg_split('/[^\p{L}\p{M}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY)));
    }
}
