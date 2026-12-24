<?php

namespace Tests\Feature;

use App\Actions\RecordPurchase;
use App\Enums\OrderStatus;
use App\Enums\Period;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Expense;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Reports;
use App\Services\ShopSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

/** What this shop adds: goods bought to sell again, income by period, delivery reach, the blog and the owner's own home page. */
class BusinessTest extends TestCase
{
    private function asOwner(): self
    {
        return $this->actingAs(User::factory()->staff()->create())->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_a_purchase_adds_stock_and_works_out_the_average_cost(): void
    {
        $size = ProductVariant::factory()->create(['stock' => 10, 'cost' => 100]);
        $supplier = Supplier::query()->create(['name' => 'Honey house']);
        $form = ['bought_on' => now()->toDateString(), 'supplier_id' => $supplier->id, 'variant_id' => $size->id, 'qty' => 10, 'unit_cost' => 190, 'extra_cost' => 100];

        $this->asOwner()->post('/admin/purchases', $form)->assertSessionHasNoErrors();
        $size->refresh();
        // 10 at 100 and 10 at 200, with the transport shared over the pieces.
        $this->assertSame([20, 150], [$size->stock, $size->cost]);
        $this->get('/admin/purchases')->assertOk()->assertSee('Honey house')->assertSee(taka(2000));

        $this->delete('/admin/purchases/'.Purchase::query()->sole()->id)->assertSessionHasNoErrors();
        $this->assertSame(10, $size->refresh()->stock);
        $this->post('/admin/purchases', ['qty' => 0] + $form)->assertSessionHasErrors('qty');
    }

    public function test_income_is_cut_into_days_weeks_ten_days_and_months(): void
    {
        $size = ProductVariant::factory()->create(['price' => 500, 'cost' => 300]);
        foreach (['2026-11-10', '2026-11-11', '2026-11-30'] as $day) {
            $this->placeOrder(variant: $size)->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => "{$day} 12:00:00", 'courier_cost' => 50])->save();
        }
        Expense::query()->create(['spent_on' => '2026-11-11', 'category' => 'Rent', 'amount' => 100]);
        $rows = fn (Period $p) => app(Reports::class)->income(CarbonImmutable::parse('2026-11-01')->startOfDay(), CarbonImmutable::parse('2026-11-30')->endOfDay(), $p);

        $this->assertCount(30, $rows(Period::Day));
        $this->assertSame([560, 560, 560], $rows(Period::TenDays)->sortKeys()->pluck('income')->values()->all());
        // An order of 560 less 300 for the goods and 50 for the courier is 210. The rent makes one row 110.
        $this->assertSame([210, 110, 210], $rows(Period::TenDays)->sortKeys()->pluck('profit')->values()->all());
        $this->assertSame(['2026-11-01' => 1680], $rows(Period::Month)->map(fn ($r) => $r['income'])->all());
        // 2026-11-07 is a Saturday, when the week starts.
        $this->assertSame(1120, $rows(Period::Week)['2026-11-07']['income']);
        foreach (Period::cases() as $period) {
            $this->assertSame(530, $rows($period)->sum('profit'));
        }
    }

    public function test_the_report_offers_every_period(): void
    {
        $this->placeOrder()->forceFill(['status' => OrderStatus::Delivered, 'delivered_at' => now()])->save();
        foreach (Period::cases() as $period) {
            $this->asOwner()->get("/admin/reports?range={$period->value}&by={$period->value}")->assertOk()->assertSee('Last 10 days')->assertSee('Income by');
        }
        $this->get('/admin/reports?from=2026-01-05&to=2026-01-01')->assertSessionHasErrors('to');
        $this->get('/admin/reports?range=year')->assertSessionHasErrors('range');
    }

    public function test_fresh_sweets_are_not_sent_too_far(): void
    {
        $size = ProductVariant::factory()->for(Product::factory()->state(['name' => 'Rosogolla', 'reach' => 'local']))->create();
        $cart = ['cart' => [$size->id => 1]];
        $this->withSession($cart)->postJson('/checkout/quote', ['district_id' => $this->addressForm(near: false)['district_id']])
            ->assertOk()->assertJsonPath('area_error', 'Rosogolla cannot be sent to this district. Please take it out of your cart or choose another address.');
        $this->withSession($cart)->post('/checkout', $this->addressForm(near: false) + ['payment_method' => 'cod'])->assertSessionHasErrors();
        $this->assertDatabaseCount('orders', 0);
        $this->withSession($cart)->post('/checkout', $this->addressForm() + ['payment_method' => 'cod'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_a_post_shows_from_its_date_and_cannot_carry_scripts(): void
    {
        $form = ['slug' => 'good-gur', 'title' => 'How to choose gur?', 'answer' => 'Look at the colour.', 'body' => "## Colour\n<script>alert(1)</script>[x](javascript:alert(1))", 'is_published' => 1];
        $this->asOwner()->post('/admin/posts', $form + ['published_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->get('/blog/good-gur')->assertNotFound();
        $this->get('/blog')->assertOk()->assertDontSee('How to choose gur?');

        $this->put('/admin/posts/good-gur', $form + ['published_at' => now()->subDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->get('/blog/good-gur')->assertOk()->assertSee('<h2>Colour</h2>', false)->assertSee('"BlogPosting"', false)
            ->assertDontSee('<script>alert(1)', false)->assertDontSee('javascript:alert', false);
        $this->get('/sitemap.xml')->assertSee('/blog/good-gur');
        $this->assertSame(1, Post::query()->count());
    }

    public function test_the_owner_changes_the_name_menu_and_home_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $home = collect(config('shop.defaults.home'))->map(fn ($p) => ['show' => 1, 'sort' => $p['sort'], 'title' => ''])->all();
        $home['blog'] = ['show' => 1, 'sort' => 0, 'title' => 'Read this first'];
        $home['questions']['show'] = 0;
        $form = ['brand' => ['name' => 'Musufi Foods'], 'home' => $home, 'links' => [['text' => 'Our story', 'url' => '/page/about'], ['text' => '', 'url' => '']]];

        $this->asOwner()->get('/admin/appearance')->assertOk();
        $this->put('/admin/appearance', ['links' => [['text' => 'Bad', 'url' => 'javascript:alert(1)']]] + $form)->assertSessionHasErrors('links.0.url');
        $this->put('/admin/appearance', $form)->assertSessionHasNoErrors();
        // Nothing is called a top seller until somebody has bought it.
        $this->get('/')->assertOk()->assertDontSee('Top selling products');
        $this->placeOrder(variant: Product::query()->where('slug', 'rosogolla')->sole()->variants()->first());
        $this->get('/')->assertOk()->assertSee('Our story')->assertSee('<title>Musufi Foods |', false)->assertSeeInOrder(['Read this first', 'Top selling products'])->assertDontSee('id="questions"', false);
        $this->assertCount(1, app(ShopSettings::class)->get('menu.links'));
    }

    public function test_the_first_banner_is_the_heading_of_the_page(): void
    {
        Banner::query()->create(['title' => 'Fresh today', 'placement' => 'hero', 'sort' => 1, 'is_active' => true]);
        $this->get('/')->assertOk()->assertSee('Fresh today</h1>', false);
    }

    public function test_every_main_banner_is_a_slide_and_the_page_keeps_one_heading(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-pause', false);
        foreach (['Fresh today', 'Winter molasses', 'Tea time'] as $sort => $title) {
            Banner::query()->create(['title' => $title, 'placement' => 'hero', 'sort' => $sort, 'is_active' => true]);
        }
        $html = $this->get('/')->assertOk()->assertSee('data-pause', false)->assertSeeInOrder(['Fresh today</h1>', 'Winter molasses</h2>', 'Tea time</h2>'], false)->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(3, substr_count($html, 'aria-roledescription="slide"'));
    }

    public function test_the_update_adds_slides_only_when_there_is_a_single_one(): void
    {
        $migration = require database_path('migrations/2026_12_24_000400_add_slides_to_the_home_page.php');
        $migration->up();
        $this->assertDatabaseCount('banners', 0);
        Banner::query()->create(['title' => 'Mine', 'placement' => 'hero', 'sort' => 0, 'is_active' => true]);
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('banners', 1 + count(json_decode(file_get_contents(database_path('data/slides.json')))));
        $this->get('/')->assertSee('Mine</h1>', false);
    }

    public function test_long_lists_have_page_numbers(): void
    {
        ProductVariant::factory()->count(13)->create();
        $this->get('/products')->assertOk()->assertSee('1 to 12 of 13')->assertSee('aria-label="Page 2"', false)->assertDontSee('rel="prev"', false);
        $this->get('/products?page=2')->assertOk()->assertSee('rel="prev"', false)->assertDontSee('rel="next"', false);
    }

    public function test_messages_from_the_contact_page_reach_the_admin(): void
    {
        $form = ['name' => 'Rahim', 'phone' => self::PHONE, 'body' => 'Do you make <b>cakes</b>?'];
        $this->post('/contact', ['website' => 'https://spam.example'] + $form)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 0);
        $this->post('/contact', ['phone' => '123'] + $form)->assertSessionHasErrors('phone');
        $this->post('/contact', $form)->assertSessionHasNoErrors();

        $this->asOwner()->get('/admin/messages')->assertOk()->assertSee('Do you make <b>cakes</b>?');
        $message = ContactMessage::query()->sole();
        $this->put("/admin/messages/{$message->id}")->assertSessionHasNoErrors();
        $this->assertNotNull($message->refresh()->answered_at);
    }

    public function test_costs_never_reach_visitors(): void
    {
        $size = ProductVariant::factory()->create(['price' => 500, 'cost' => 317]);
        app(RecordPurchase::class)->handle(['bought_on' => now()->toDateString(), 'variant_id' => $size->id, 'qty' => 1, 'unit_cost' => 317], User::factory()->staff()->create()->id);
        foreach (['/', '/products', '/products/'.$size->product->slug, '/sitemap.xml', '/llms.txt'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('317');
        }
    }
}
