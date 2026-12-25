<?php

namespace App\Services;

use App\Enums\DeliveryZone;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Support\Geo;
use Illuminate\Support\Collection;

/**
 * Facts about the shop and its products in the schema.org format, for search
 * engines and AI assistants. Only say here what the page itself also shows:
 * Google penalises markup that visitors cannot see.
 */
class StructuredData
{
    private ?bool $hasReturnsPage = null;

    public function __construct(private readonly ShopSettings $settings) {}

    /** @return array<string, mixed> */
    public function shop(): array
    {
        $contact = $this->settings->get('contact');
        $phone = $this->settings->phone() ? '+88'.$this->settings->phone() : null;
        $geo = app(Geo::class);
        $ids = array_filter(['DBID' => $contact['dbid'], 'Trade licence' => $contact['trade_licence']]);

        return $this->graph(
            array_filter([
                // An online store is a kind of organization, but simple readers only look for the word itself.
                '@type' => ['Organization', 'OnlineStore'],
                '@id' => $this->shopId(),
                'name' => config('app.name'),
                'alternateName' => 'মুসুফি',
                'url' => url('/'),
                'logo' => $this->settings->logoUrl(),
                'image' => $this->settings->shareUrl(),
                'description' => $this->settings->description(),
                'telephone' => $phone,
                'address' => ['@type' => 'PostalAddress', 'streetAddress' => $contact['address'], 'addressLocality' => $geo->districtName((int) $contact['district_id']), 'addressRegion' => $geo->divisionName((int) $contact['district_id']), 'addressCountry' => 'BD'],
                'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
                'contactPoint' => $phone === null ? null : ['@type' => 'ContactPoint', 'telephone' => $phone, 'contactType' => 'customer service', 'areaServed' => 'BD', 'availableLanguage' => ['bn', 'en']],
                'sameAs' => array_values(array_filter([$contact['facebook']])),
                'identifier' => array_map(fn ($name, $value) => ['@type' => 'PropertyValue', 'name' => $name, 'value' => $value], array_keys($ids), array_values($ids)),
            ]),
            ['@type' => 'WebSite', '@id' => url('/').'#website', 'name' => config('app.name'), 'url' => url('/'), 'inLanguage' => app()->getLocale(), 'publisher' => ['@id' => $this->shopId()]],
        );
    }

    /**
     * Sizes are variants of one product, each with its own price and address.
     *
     * @param  Collection<int, Review>  $reviews
     * @return array<string, mixed>
     */
    public function product(Product $product, Collection $reviews, float $rating, int $reviewCount): array
    {
        $url = route('products.show', $product);
        $images = $this->pictures($product);
        $brand = ['@type' => 'Brand', 'name' => config('app.name')];
        $description = $product->summary ?: $product->short;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'ProductGroup',
            '@id' => $url.'#product',
            'productGroupID' => $product->slug,
            'name' => $product->localName(),
            'alternateName' => $product->localName() === $product->name ? $product->name_bn : $product->name,
            'description' => $description,
            'url' => $url,
            'image' => $images,
            'category' => $product->category->localName(),
            'brand' => $brand,
            'variesBy' => ['https://schema.org/size'],
            'additionalProperty' => array_map(fn ($f) => ['@type' => 'PropertyValue', 'name' => $f['label'], 'value' => $f['value']], $product->facts ?? []),
            'aggregateRating' => $reviewCount ? ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviewCount] : null,
            'review' => $reviews->take(5)->map(fn (Review $r) => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r->user->name],
                'datePublished' => $r->created_at->toDateString(),
                'reviewBody' => $r->body,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5],
            ])->values()->all(),
            'hasVariant' => $product->activeVariants->map(fn (ProductVariant $v) => array_filter([
                '@type' => 'Product',
                'sku' => $v->sku ?: $product->slug.'-'.$v->id,
                'name' => "{$product->localName()}, {$v->localLabel()}",
                'description' => $description,
                'size' => $v->localLabel(),
                'image' => $images,
                'brand' => $brand,
                'offers' => $this->offer($product, $v),
            ]))->all(),
        ]);
    }

    /**
     * Only the addresses. Google reads prices and pictures on the page of the
     * product, and asks shops not to repeat them on pages with many products.
     *
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>
     */
    public function productList(string $name, Collection $products): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $name,
            'itemListElement' => $products->values()->map(fn (Product $p, int $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $p->localName(), 'url' => route('products.show', $p),
            ])->all(),
        ];
    }

    /**
     * @param  list<array{q: string, a: string}>  $items
     * @return array<string, mixed>
     */
    public function questions(array $items): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($i) => ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']]], $items),
        ];
    }

    /** @return array<string, mixed> */
    public function post(Post $post): array
    {
        $url = route('blog.show', $post);

        return array_filter([
            '@context' => 'https://schema.org', '@type' => 'BlogPosting', '@id' => $url.'#post',
            'headline' => $post->title,
            'description' => $post->summary(),
            'image' => $post->imageUrl() ? url($post->imageUrl()) : null,
            'datePublished' => $post->published_at->toIso8601String(),
            'dateModified' => $post->updated_at->max($post->published_at)->toIso8601String(),
            'inLanguage' => app()->getLocale(),
            'mainEntityOfPage' => $url,
            'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author] : ['@type' => 'Organization', '@id' => $this->shopId(), 'name' => config('app.name')],
            'publisher' => ['@type' => 'Organization', '@id' => $this->shopId(), 'name' => config('app.name')],
        ]);
    }

    /** @return array<string, mixed> */
    private function offer(Product $product, ProductVariant $size): array
    {
        return array_filter([
            '@type' => 'Offer',
            'url' => route('products.show', [$product, 'size' => $size->id]),
            'price' => $size->price,
            'priceCurrency' => 'BDT',
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability' => 'https://schema.org/'.($size->inStock() ? 'InStock' : 'OutOfStock'),
            'seller' => ['@type' => 'Organization', '@id' => $this->shopId(), 'name' => config('app.name')],
            'shippingDetails' => $this->shipping($size->price),
            'hasMerchantReturnPolicy' => $this->returns(),
        ]);
    }

    /**
     * The photos, or the drawing that the page shows until there is one. Google
     * leaves out a product without a picture. The drawings are in public/art.
     *
     * @return list<string>
     */
    private function pictures(Product $product): array
    {
        $art = array_key_exists((string) $product->art, config('shop.art')) ? $product->art : 'jar';

        return $product->images->map(fn ($image) => url($image->url()))->values()->all() ?: [asset("art/{$art}.png")];
    }

    /**
     * A link to the shop's own rules, so the two can never differ.
     *
     * @return array<string, string>|null
     */
    private function returns(): ?array
    {
        $this->hasReturnsPage ??= Page::query()->where('slug', 'returns')->where('is_published', true)->exists();

        return $this->hasReturnsPage ? ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'BD', 'merchantReturnLink' => route('page', 'returns')] : null;
    }

    /** Google knows no regions inside Bangladesh, so this is the most anyone pays. */
    private function shipping(int $price): array
    {
        $fees = array_map(fn (DeliveryZone $zone) => $this->settings->deliveryFee($zone, $price), DeliveryZone::cases());

        return [
            '@type' => 'OfferShippingDetails',
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'BD'],
            'shippingRate' => ['@type' => 'MonetaryAmount', 'maxValue' => max($fees), 'currency' => 'BDT'],
        ];
    }

    private function shopId(): string
    {
        return url('/').'#shop';
    }

    /** @return array<string, mixed> */
    private function graph(array ...$things): array
    {
        return ['@context' => 'https://schema.org', '@graph' => $things];
    }
}
