<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    public function test_every_public_page_opens_with_the_starting_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        config(['shop.locales' => ['en' => 'English', 'bn' => 'বাংলা']]);
        foreach (['bn', 'en'] as $locale) {
            $this->withSession(['locale' => $locale]);
            foreach (['/', '/products', '/category/sweets', '/blog', '/faq', '/contact', '/cart', '/track', '/login', '/register', '/forgot-password', '/sitemap.xml', '/robots.txt', '/llms.txt'] as $url) {
                $this->get($url)->assertOk();
            }
            Product::query()->pluck('slug')->each(fn ($slug) => $this->get("/products/{$slug}")->assertOk());
            Page::query()->pluck('slug')->each(fn ($slug) => $this->get("/page/{$slug}")->assertOk());
        }
    }

    public function test_seeding_again_does_not_duplicate_or_overwrite(): void
    {
        $this->seed(DatabaseSeeder::class);
        Product::query()->first()->update(['name' => 'Changed']);
        $count = ProductVariant::query()->count();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($count, ProductVariant::query()->count());
        $this->assertDatabaseHas('products', ['name' => 'Changed']);
    }

    public function test_drafts_are_hidden_everywhere(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory()->state(['status' => ProductStatus::Draft, 'name' => 'গোপন পণ্য']))->create();

        $this->get('/products/'.$variant->product->slug)->assertNotFound();
        $this->get('/products')->assertDontSee('গোপন পণ্য');
        $this->postJson('/cart', ['variant_id' => $variant->id])->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($variant->product->slug);
    }

    public function test_search_and_filters(): void
    {
        ProductVariant::factory()->for(Product::factory()->state(['name' => 'Himsagar', 'name_bn' => 'আম']))->create(['price' => 900]);
        ProductVariant::factory()->for(Product::factory()->state(['name' => 'Mustard oil', 'name_bn' => 'সরিষার তেল']))->create(['price' => 300]);

        $this->get('/products?q='.urlencode('আম'))->assertSee('Himsagar')->assertDontSee('Mustard oil</', false);
        $this->get('/products?q=%25')->assertOk()->assertDontSee('Mustard oil</', false);
        $this->get('/products?max=400&sort=price_low')->assertOk()->assertSee('Mustard oil');
    }

    public function test_the_home_page_shows_only_approved_reviews_of_visible_products(): void
    {
        $this->get('/')->assertOk()->assertSee('Yours can be the first')->assertDontSee('<blockquote', false);

        $hidden = Product::factory()->create(['status' => ProductStatus::Draft]);
        $shown = ProductVariant::factory()->create()->product;
        foreach ([[$shown, 'approved', 'Lovely <b>honey</b>'], [$shown, 'pending', 'Not checked yet'], [$hidden, 'approved', 'About a draft']] as [$product, $status, $body]) {
            $product->reviews()->make(['rating' => 5, 'body' => $body])
                ->forceFill(['user_id' => User::factory()->create()->id, 'status' => $status])->save();
        }
        $this->get('/')->assertSee('What our customers say')->assertSee('Lovely <b>honey</b>')
            ->assertDontSee('Not checked yet')->assertDontSee('About a draft')->assertDontSee('Yours can be the first');
    }

    public function test_the_list_shows_combos_offers_and_another_order(): void
    {
        $make = fn (string $name, array $product, array $size) => ProductVariant::factory()->for(Product::factory()->create(['name' => $name] + $product))->create($size);
        $make('Family pack', ['is_combo' => true, 'created_at' => now()->subDay()], ['price' => 1230, 'compare_at' => null]);
        $make('Plain jar', ['created_at' => now()->subDays(2)], ['price' => 300, 'compare_at' => 350]);
        $names = fn (string $query) => $this->get('/products'.$query)->assertOk()->viewData('products')->pluck('name')->all();

        $this->assertSame(['Family pack'], $names('?show=combos'));
        $this->assertSame(['Plain jar'], $names('?show=products'));
        $this->assertSame(['Family pack', 'Plain jar'], $names('?sort=newest'));
        $this->assertSame(['Plain jar', 'Family pack'], $names('?sort=oldest'));
        $this->assertSame(['Plain jar'], $names('?sort=offers'));
        $this->assertSame(['Plain jar'], $names('?offer=1'));
        $this->assertSame(['Plain jar'], $names('?max=500'));
        $page = $this->get('/products?max=500&per_page=24');
        $this->assertSame([1250, 24], [$page->viewData('highest'), $page->viewData('products')->perPage()], 'The slider keeps its length while a price is chosen.');

        // The card shows the size that fits, and the order follows the prices people see.
        $pack = Product::query()->where('name', 'Family pack')->sole();
        ProductVariant::factory()->for($pack)->create(['price' => 200, 'compare_at' => null, 'sort' => 5]);
        $pack->variants()->where('price', 1230)->update(['is_default' => true]);
        $prices = fn (string $query) => $this->get('/products'.$query)->viewData('products')->map(fn ($p) => $p->mainVariant()->price)->all();
        $this->assertSame([300, 1230], $prices('?sort=price_low'));
        $this->assertSame([200, 300], $prices('?sort=price_low&max=500'));

        $this->get('/products?per_page=5000')->assertSessionHasErrors('per_page');
        $this->get('/products?q=nothinglikethis')->assertOk();
    }

    public function test_the_home_page_puts_what_sells_most_first(): void
    {
        $make = fn (string $name) => ProductVariant::factory()->for(Product::factory()->state(['name' => $name]))->create();
        [$unsold, $some, $most] = [$make('Unsold jar'), $make('Some jar'), $make('Popular jar')];
        $this->get('/')->assertOk()->assertDontSee('Best selling');

        $this->placeOrder(qty: 1, variant: $some);
        $this->placeOrder(qty: 3, variant: $most, phone: '01812345678');
        $page = $this->get('/')->assertSeeInOrder(['Top selling products', 'Popular jar', 'Some jar', 'Unsold jar']);
        $this->assertSame(2, substr_count($page->getContent(), 'Best selling'), 'Only products that were really sold carry the mark.');

        $this->post('/cart', ['variant_id' => $unsold->id, 'buy_now' => 1])->assertRedirect(route('checkout'));
    }

    public function test_the_home_page_never_hides_a_product(): void
    {
        $make = fn (string $name, Category $category, array $more = []) => ProductVariant::factory()
            ->for(Product::factory()->for($category)->state(['name' => $name] + $more))->create();
        [$honey, $mango] = [Category::factory()->create(), Category::factory()->create()];
        $make('Only mango', $mango);
        $make('Honey 1', $honey);

        // A new shop with two products still shows both, but no rows that look empty.
        $page = $this->get('/')->assertOk()->assertSeeInOrder(['Just for you', 'Only mango', 'Honey 1'])->assertDontSee('Combo deals')->assertDontSee('Load more');
        $this->assertCount(0, $page->viewData('shelves'));

        foreach (range(2, 10) as $n) {
            $make("Honey {$n}", $honey);
        }
        $make('Family pack', $mango, ['is_combo' => true]);
        $page = $this->get('/')->assertSee('Combo deals')->assertSee('Load more');
        $this->assertSame([$honey->id], $page->viewData('shelves')->pluck('id')->all());

        $names = fn (int $n) => $this->get("/just-for-you?page={$n}")->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->viewData('products')->pluck('name');
        $this->assertSame($page->viewData('forYou')->pluck('name')->all(), $names(1)->all());
        $this->assertCount(12, $names(1)->merge($names(2))->unique());
        $this->get('/just-for-you?page=2')->assertDontSee('Load more');
    }

    public function test_the_wide_banner_shows_only_when_there_is_one(): void
    {
        $this->assertNull($this->get('/')->viewData('wideBanner'));
        Banner::query()->create(['title' => 'Winter offer', 'placement' => 'wide', 'sort' => 0, 'is_active' => true]);
        $this->get('/')->assertOk()->assertSee('Winter offer');
    }

    public function test_what_people_type_is_shown_as_text(): void
    {
        $this->get('/products?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_page_text_cannot_carry_html_or_scripts(): void
    {
        Page::query()->create(['slug' => 'x', 'title' => 'X', 'is_published' => true, 'body' => "<script>alert(1)</script>\n\n[go](javascript:alert(1))"]);
        $this->get('/page/x')->assertOk()->assertDontSee('<script>alert(1)', false)->assertDontSee('href="javascript:', false);
    }

    public function test_cart_can_be_changed(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500, 'stock' => 3]);

        $this->postJson('/cart', ['variant_id' => $variant->id, 'qty' => 2])->assertOk();
        $this->postJson('/cart', ['variant_id' => $variant->id, 'qty' => 5])->assertOk();
        $this->assertSame([$variant->id => 3], session('cart'));
        $this->postJson('/cart', ['variant_id' => $variant->id])->assertStatus(422);
        $this->postJson('/cart', ['variant_id' => $variant->id, 'qty' => -4])->assertStatus(422);
        $this->patchJson("/cart/{$variant->id}", ['qty' => 1])->assertOk();
        $this->deleteJson("/cart/{$variant->id}")->assertOk();
        $this->assertEmpty(session('cart'));
    }

    public function test_tracking_needs_the_number_and_the_phone(): void
    {
        $order = $this->placeOrder();

        $this->post('/track', ['number' => strtolower($order->number), 'phone' => self::PHONE])->assertOk()->assertSee($order->number);
        $this->from('/track')->post('/track', ['number' => $order->number, 'phone' => '01799999999'])->assertRedirect('/track')->assertSessionHasErrors('number');
        $this->get("/account/orders/{$order->number}")->assertRedirect('/login');
    }
}
