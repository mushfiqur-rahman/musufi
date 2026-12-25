<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShopSettings;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

/** What search engines and AI assistants read. */
class SearchEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** @return array<string, array<string, mixed>> The structured data on a page, by type. */
    private function schema(string $url): array
    {
        preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $this->get($url)->assertOk()->getContent(), $found);

        return collect($found[1])->map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR))
            ->flatMap(fn ($data) => $data['@graph'] ?? [$data])->keyBy(fn (array $thing) => implode(' ', (array) $thing['@type']))->all();
    }

    public function test_every_indexed_page_has_one_heading_and_its_own_title_and_description(): void
    {
        $urls = ['/', '/products', '/track', '/faq', '/contact',
            ...Category::query()->pluck('slug')->map(fn ($s) => "/category/{$s}"),
            ...Product::query()->pluck('slug')->map(fn ($s) => "/products/{$s}"),
            ...Page::query()->pluck('slug')->map(fn ($s) => "/page/{$s}")];
        $titles = $descriptions = [];
        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/<h1\b/', $html), "{$url} needs exactly one h1.");
            $this->assertSame(1, preg_match('/<meta name="description" content="([^"]{20,})"/', $html, $description), "{$url} has no description.");
            $this->assertSame(1, preg_match_all('/<link rel="canonical"/', $html));
            $this->assertSame(1, preg_match_all('/property="og:image"/', $html));
            $this->assertStringNotContainsString('name="robots"', $html);
            preg_match('/<title>([^<]+)</', $html, $title);
            [$titles[], $descriptions[]] = [$title[1], $description[1]];
        }
        $this->assertSame($titles, array_unique($titles));
        $this->assertSame($descriptions, array_unique($descriptions));
    }

    public function test_a_product_describes_every_size_and_shows_the_same_prices(): void
    {
        $product = Product::query()->with('activeVariants')->where('slug', 'sundarban-honey')->sole();
        $schema = $this->schema('/products/sundarban-honey');
        $group = $schema['ProductGroup'];
        $page = $this->get('/products/sundarban-honey');

        $this->assertCount($product->activeVariants->count(), $group['hasVariant']);
        foreach ($product->activeVariants as $i => $variant) {
            $offer = $group['hasVariant'][$i]['offers'];
            $this->assertSame([$variant->price, 'BDT', 'https://schema.org/InStock'], [$offer['price'], $offer['priceCurrency'], $offer['availability']]);
            $this->assertSame(120, $offer['shippingDetails']['shippingRate']['maxValue']);
            $page->assertSee(taka($variant->price));
        }
        $this->assertArrayNotHasKey('aggregateRating', $group, 'No reviews, so no rating is claimed.');
        foreach ([$group, ...$group['hasVariant']] as $item) {
            $this->assertStringContainsString('/art/', $item['image'][0], 'Google needs a picture. Without a photo it is the drawing on the page.');
            $this->assertSame(config('app.name'), $item['brand']['name']);
        }
        $this->assertSame(route('page', 'returns'), $group['hasVariant'][0]['offers']['hasMerchantReturnPolicy']['merchantReturnLink']);
        $this->assertCount(3, $schema['BreadcrumbList']['itemListElement']);
        $page->assertSee($schema['FAQPage']['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_every_drawing_has_a_picture_file_and_lists_only_link_to_products(): void
    {
        foreach (array_keys(config('shop.art')) as $art) {
            $this->assertFileExists(public_path("art/{$art}.png"));
        }
        foreach (['/', '/products'] as $page) {
            $items = $this->schema($page)['ItemList']['itemListElement'];
            $this->assertNotEmpty($items);
            foreach ($items as $item) {
                $this->assertSame(['@type', 'position', 'name', 'url'], array_keys($item));
            }
        }
    }

    public function test_a_link_to_one_size_opens_with_that_size(): void
    {
        $variant = ProductVariant::query()->whereRelation('product', 'slug', 'sundarban-honey')->orderByDesc('price')->first();
        $this->get("/products/sundarban-honey?size={$variant->id}")->assertViewHas('main', fn ($v) => $v->is($variant))
            ->assertSee('<link rel="canonical" href="'.route('products.show', 'sundarban-honey').'">', false);
        $this->get('/products/sundarban-honey?size=999999')->assertOk();
    }

    public function test_the_home_page_answers_with_the_current_settings(): void
    {
        app(ShopSettings::class)->save(['delivery' => ['local_fee' => 75] + config('shop.defaults.delivery')]);
        $schema = $this->schema('/');
        $this->assertArrayHasKey('Organization OnlineStore', $schema);
        $this->assertArrayHasKey('WebSite', $schema);
        $answer = $schema['FAQPage']['mainEntity'][0]['acceptedAnswer']['text'];
        $this->assertStringContainsString(taka(75), $answer);
        $this->get('/')->assertSee($answer);
        $this->get('/llms.txt')->assertSee($answer)->assertSee(route('page', 'returns'));
    }

    public function test_the_questions_page_shows_every_answer_it_claims(): void
    {
        Faq::query()->where('topic', 'products')->update(['is_published' => false]);
        $claimed = $this->schema('/faq')['FAQPage']['mainEntity'];
        $this->assertCount(4 + Faq::query()->published()->count(), $claimed);
        $page = $this->get('/faq')->assertDontSee('Our products')->assertDontSee('Where do your products come from?');
        foreach ($claimed as $item) {
            $page->assertSee($item['name'])->assertSee($item['acceptedAnswer']['text']);
        }
        $this->get('/sitemap.xml')->assertSee(route('faq'));
        $this->get('/sitemap.xml')->assertSee(route('contact'));
        $this->get('/')->assertSee(route('faq'));
    }

    public function test_the_sitemap_lists_every_indexed_page_and_browsers_can_show_it(): void
    {
        $answer = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
        $policy = $answer->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'none'; style-src 'unsafe-inline'", $policy);
        $this->assertStringNotContainsString('script-src', $policy);
        $this->assertStringNotContainsString("'unsafe-inline'", $this->get('/')->headers->get('Content-Security-Policy'));

        $urls = [];
        foreach (simplexml_load_string($answer->getContent())->url as $entry) {
            $urls[] = (string) $entry->loc;
        }
        $this->assertSame($urls, array_unique($urls));
        $this->assertCount(6 + Category::query()->active()->count() + Product::query()->visible()->count() + Page::query()->published()->count() + Post::query()->published()->count(), $urls);
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('<link rel="canonical" href="'.$url.'">', false);
        }
    }

    public function test_later_list_pages_have_their_own_address(): void
    {
        ProductVariant::factory()->count(13)->create();
        $this->get('/products?page=2&sort=newest')->assertSee('<link rel="canonical" href="'.route('products.index').'?page=2">', false);
        $this->get('/products?sort=newest')->assertSee('<link rel="canonical" href="'.route('products.index').'">', false);
    }

    public function test_ai_crawlers_are_welcome_but_not_in_private_pages(): void
    {
        $robots = $this->get('/robots.txt')->getContent();
        $this->assertMatchesRegularExpression('/User-agent: \*\n(User-agent: [\w-]+\n)+Disallow: \/admin\n/', $robots);
        $this->assertStringContainsString('User-agent: OAI-SearchBot', $robots);
        $this->assertDoesNotMatchRegularExpression('/^Disallow: \/$/m', $robots);
    }

    public function test_the_owner_pastes_the_tag_from_google(): void
    {
        $settings = ['seo' => ['google' => '<meta name="google-site-verification" content="abc-123_X" />', 'bing' => '']] + config('shop.defaults');
        $settings['payment']['cod'] = 1;
        $settings['announcement'] = ['active' => 0, 'text' => ''];
        $this->actingAs(User::factory()->staff()->create())->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abc-123_X">', false);
        $this->put('/admin/settings', ['seo' => ['google' => '"><script>']] + $settings)->assertSessionHasErrors('seo.google');
    }
}
