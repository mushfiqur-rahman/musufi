<?php

namespace App\Http\Requests\Admin;

use App\Actions\AddProductPhotos;
use App\Enums\DeliveryZone;
use App\Enums\ProductStatus;
use App\Models\ProductVariant;
use App\Services\ImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public const SLUG = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';

    protected function prepareForValidation(): void
    {
        // Rows that were added to the form but left empty are not mistakes.
        foreach (['facts', 'sections', 'faq', 'variants'] as $list) {
            $rows = array_filter((array) $this->input($list, []), fn ($row) => is_array($row)
                && filled(implode('', array_filter(array_diff_key($row, ['id' => 1, 'low_stock' => 1, 'is_active' => 1]), 'is_scalar'))));
            $this->merge([$list => array_values($rows)]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'slug' => ['required', 'string', 'max:80', self::SLUG, Rule::unique('products')->ignore($product)],
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'search_words' => ['nullable', 'string', 'max:500'],
            'short' => ['nullable', 'string', 'max:160'],
            'badge' => ['nullable', 'string', 'max:40'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'origin' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['required', 'boolean'],
            'is_combo' => ['required', 'boolean'],
            'is_resale' => ['sometimes', 'boolean'],
            'reach' => ['sometimes', Rule::enum(DeliveryZone::class)],
            'art' => ['sometimes', 'nullable', Rule::in(array_keys(config('shop.art')))],
            'sort' => ['required', 'integer', 'between:0,9999'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'facts' => ['array', 'max:30'],
            'facts.*.label' => ['required', 'string', 'max:60'],
            'facts.*.value' => ['required', 'string', 'max:300'],
            'sections' => ['array', 'max:20'],
            'sections.*.q' => ['required', 'string', 'max:200'],
            'sections.*.a' => ['required', 'string', 'max:2000'],
            'faq' => ['array', 'max:20'],
            'faq.*.q' => ['required', 'string', 'max:200'],
            'faq.*.a' => ['required', 'string', 'max:2000'],
            'variants' => ['required', 'array', 'min:1', 'max:20'],
            // A size id must belong to this product, or one product's form could edit another's prices.
            'variants.*.id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $product?->id ?? 0)],
            'variants.*.label' => ['required', 'string', 'max:80'],
            'variants.*.label_bn' => ['nullable', 'string', 'max:80'],
            'variants.*.price' => ['required', 'integer', 'min:1', 'max:1000000'],
            'variants.*.compare_at' => ['nullable', 'integer', 'max:1000000', 'gt:variants.*.price'],
            'variants.*.cost' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.sku' => ['nullable', 'string', 'max:40', 'distinct'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.low_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.is_active' => ['required', 'boolean'],
            'default_variant' => ['nullable', 'integer', 'min:0', 'max:19'],
            'images' => ['array', 'max:'.max(0, AddProductPhotos::MAX - ($product?->images()->count() ?? 0))],
            'images.*' => ImageStore::RULES,
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('variants') as $i => $variant) {
                $sku = $variant['sku'] ?? null;
                if (filled($sku) && ProductVariant::query()->where('sku', $sku)->whereKeyNot($variant['id'] ?? 0)->exists()) {
                    $validator->errors()->add("variants.$i.sku", "SKU {$sku} is already used by another size.");
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The web address may only have small English letters, numbers and hyphens, like nolen-gur-sandesh.',
            'variants.required' => 'Add at least one size with a price.',
            'variants.*.compare_at.gt' => 'The old price must be higher than the price.',
            'images.max' => 'A product can have up to '.AddProductPhotos::MAX.' photos.',
            'images.*.max' => 'A photo is bigger than 10 MB. Choose a smaller one.',
            'images.*.dimensions' => 'A photo is more than 8200 pixels wide or high. Choose a smaller one.',
            'images.*' => 'A photo could not be read. Choose a JPG, PNG or WebP picture.',
        ];
    }
}
