<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;
use App\Services\ImageStore;
use App\Services\ShopSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    /** The smallest possible real PNG, so the tests do not need PHP's gd extension. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->staff()->create())->withSession(['auth.password_confirmed_at' => time()]);
    }

    private function png(string $name = 'honey.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG));
    }

    /** @return array<string, mixed> */
    private function productForm(array $changes = []): array
    {
        return $changes + [
            'name' => 'Black seed', 'name_bn' => 'কালোজিরা', 'search_words' => 'kalojira, kalijeera', 'slug' => 'black-seed', 'category_id' => Category::factory()->create()->id,
            'status' => 'published', 'is_featured' => '0', 'is_combo' => '1', 'sort' => 1, 'default_variant' => 1,
            'variants' => [
                ['label' => '100 g', 'price' => 150, 'stock' => 20, 'low_stock' => 5, 'is_active' => 1],
                ['label' => '200 g', 'price' => 280, 'compare_at' => 300, 'cost' => 200, 'stock' => '', 'low_stock' => 5, 'is_active' => 1],
            ],
            'facts' => [['label' => 'উৎস', 'value' => 'সাতক্ষীরা'], ['label' => '', 'value' => '']],
        ];
    }

    public function test_questions_are_written_changed_and_deleted(): void
    {
        $form = ['topic' => 'returns', 'question' => 'Is this <b>safe</b>?', 'answer' => 'Yes.', 'is_published' => 1, 'sort' => 1];
        $this->post('/admin/faqs', ['topic' => 'nonsense'] + $form)->assertSessionHasErrors('topic');
        $this->post('/admin/faqs', $form)->assertRedirect('/admin/faqs');
        $faq = Faq::query()->sole();
        $this->get('/admin/faqs')->assertOk()->assertSee('Is this <b>safe</b>?');
        $this->get("/admin/faqs/{$faq->id}/edit")->assertOk();
        $this->get('/admin/faqs/create')->assertOk();
        $this->get('/faq')->assertOk()->assertSee('Is this <b>safe</b>?');
        $this->put("/admin/faqs/{$faq->id}", ['is_published' => 0] + $form);
        $this->get('/faq')->assertDontSee('Is this <b>safe</b>?');
        $this->delete("/admin/faqs/{$faq->id}")->assertSessionHas('success');
        $this->assertModelMissing($faq);
    }

    public function test_a_long_menu_only_opens_the_part_you_are_in(): void
    {
        $open = function (string $url): array {
            preg_match('/<aside.*?<\/aside>/s', $this->get($url)->assertOk()->getContent(), $menu);
            preg_match_all('/<details[^>]*\sopen[\s>].*?<\/i>([^<]+)/s', $menu[0], $found);

            return array_map(trim(...), $found[1]);
        };
        $this->assertSame([], $open('/admin'));
        $this->assertSame(['Catalogue'], $open('/admin/categories/create'));
        $this->assertSame(['Shop'], $open('/admin/settings'));

        // Order staff have few links, so nothing is hidden from them.
        $this->actingAs(User::factory()->staff('order_staff')->create());
        $this->assertSame(['Customers', 'Catalogue'], $open('/admin'));
        $this->get('/admin')->assertDontSee('Profit report');
    }

    public function test_every_admin_page_opens(): void
    {
        $customer = User::factory()->create();
        $order = $this->placeOrder($customer);
        $product = $order->items->first()->product;
        $coupon = Coupon::factory()->create(['ends_at' => now()->addDay()]);
        $banner = Banner::query()->create(['title' => 'Hi', 'url' => '/products']);
        $page = Page::query()->create(['slug' => 'about', 'title' => 'About', 'body' => 'Text']);
        Expense::query()->create(['spent_on' => now(), 'category' => 'Packaging', 'amount' => 100]);
        (new Review)->forceFill(['product_id' => $product->id, 'user_id' => $customer->id, 'rating' => 5, 'body' => 'Good'])->save();
        (new ReturnRequest)->forceFill(['order_id' => $order->id, 'user_id' => $customer->id, 'reason' => 'damaged', 'details' => 'Broken jar'])->save();
        $this->post('/admin/blocked-phones', ['phone' => '01811111111', 'reason' => 'Fake orders']);

        foreach ([
            '', '/orders', '/orders?q=017&status=new&payment=unpaid&from=2026-01-01&to=2030-01-01', '/orders/new', "/orders/{$order->number}",
            "/orders/invoices?orders[]={$order->number}", '/returns', '/blocked-phones', '/products', '/products/create', "/products/{$product->slug}/edit",
            '/categories', '/categories/create', "/categories/{$product->category->slug}/edit", '/inventory', '/inventory?low=1', '/customers', "/customers/{$customer->id}",
            '/coupons', '/coupons/create', "/coupons/{$coupon->id}/edit", '/reviews', '/banners', '/banners/create', "/banners/{$banner->id}/edit",
            '/pages', '/pages/create', "/pages/{$page->slug}/edit", '/expenses', '/reports', '/settings', '/staff', '/activity',
        ] as $url) {
            $response = $this->get("/admin{$url}");
            $this->assertSame(200, $response->status(), "/admin{$url}: ".($response->exception?->getMessage() ?? ''));
        }
    }

    public function test_an_order_moves_step_by_step(): void
    {
        $order = $this->placeOrder();
        $url = "/admin/orders/{$order->number}";

        $this->post("{$url}/status", ['status' => 'delivered'])->assertSessionHasErrors('status');
        foreach (['confirmed', 'packed', 'shipped', 'on_the_way', 'delivered'] as $status) {
            $this->post("{$url}/status", ['status' => $status])->assertSessionHasNoErrors();
        }
        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(6, $order->events()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.status', 'subject' => $order->number]);

        $this->put("{$url}/payment", ['payment_method' => 'cod', 'payment_status' => 'paid', 'paid_amount' => $order->total, 'refund_amount' => 0])->assertSessionHasNoErrors();
        $this->put("{$url}/payment", ['payment_method' => 'cod', 'payment_status' => 'paid', 'paid_amount' => $order->total + 1, 'refund_amount' => 0])->assertSessionHasErrors('paid_amount');
        $this->put("{$url}/shipping", ['courier' => 'Steadfast', 'tracking_no' => 'ABC1', 'courier_cost' => 70])->assertSessionHasNoErrors();
        $this->get('/admin/reports')->assertOk()->assertSee(taka(190));
    }

    public function test_returned_goods_go_back_in_stock_only_when_ticked(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 10]);
        foreach ([[0, 9], [1, 9]] as [$restock, $expected]) {
            $order = $this->placeOrder(variant: $variant);
            foreach (['confirmed', 'packed', 'shipped', 'on_the_way', 'delivered'] as $status) {
                $this->post("/admin/orders/{$order->number}/status", ['status' => $status]);
            }
            $this->post("/admin/orders/{$order->number}/status", ['status' => 'returned', 'restock' => $restock]);
            $this->assertSame($expected, $variant->refresh()->stock);
        }
    }

    public function test_staff_can_enter_a_phone_order(): void
    {
        $variant = ProductVariant::factory()->create(['price' => 500]);
        $this->post('/admin/orders', $this->addressForm() + [
            'source' => 'facebook', 'payment_method' => 'cod', 'items' => [['variant_id' => $variant->id, 'qty' => 2]],
        ])->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame(['facebook', 1060], [$order->source, $order->total]);
    }

    public function test_a_product_is_created_edited_and_deleted(): void
    {
        $this->post('/admin/products', $this->productForm())->assertSessionHasNoErrors();
        $product = Product::query()->with('variants')->sole();
        $this->assertCount(1, $product->facts);
        $this->assertSame([20, null], $product->variants->pluck('stock')->all());
        $this->assertTrue($product->variants[1]->is_default);
        $this->get('/products/black-seed')->assertOk()->assertSee('Black seed');
        $this->get('/products?q=kalojira')->assertSee('>Black seed<', false);

        $form = $this->productForm(['name' => 'নতুন নাম']);
        $form['variants'] = [['id' => $product->variants[0]->id, 'label' => '100 g', 'price' => 160, 'low_stock' => 5, 'is_active' => 1]];
        $form['default_variant'] = 0;
        $this->put('/admin/products/black-seed', $form)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_variants', ['id' => $product->variants[0]->id, 'price' => 160, 'stock' => 20]);

        $order = $this->placeOrder(variant: $product->variants[0]->refresh());
        $this->delete('/admin/products/black-seed')->assertRedirect('/admin/products');
        $this->get("/admin/orders/{$order->number}")->assertOk()->assertSee('নতুন নাম');
    }

    public function test_a_product_form_cannot_change_another_products_prices(): void
    {
        $other = ProductVariant::factory()->create();
        $form = $this->productForm();
        $form['variants'][0]['id'] = $other->id;
        $this->post('/admin/products', $form)->assertSessionHasErrors('variants.0.id');
    }

    public function test_a_new_product_is_saved_with_its_photos(): void
    {
        Storage::fake('public');
        $this->post('/admin/products', $this->productForm(['images' => [$this->png(), $this->png()]]))->assertSessionHasNoErrors();
        $this->assertSame(2, Product::query()->where('slug', 'black-seed')->sole()->images()->count());
    }

    public function test_only_real_pictures_can_be_uploaded(): void
    {
        Storage::fake('public');
        $this->post('/admin/products', $this->productForm());
        $product = Product::query()->where('slug', 'black-seed')->sole();
        $url = '/admin/products/black-seed';
        $save = fn (UploadedFile $photo) => $this->put($url, $this->productForm(['images' => [$photo]]));

        $save($this->png('shell.php.png'))->assertSessionHasNoErrors();
        $path = $product->images()->sole()->path;
        $this->assertMatchesRegularExpression('#^products/[A-Za-z0-9]{40}\.(png|webp)$#', $path);
        Storage::disk('public')->assertExists($path);

        foreach (['shell.php' => '<?php echo 1;', 'fake.png' => '<?php echo 1;', 'x.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>1</script></svg>'] as $name => $content) {
            $save(UploadedFile::fake()->createWithContent($name, $content))->assertSessionHasErrors('images.0');
        }
        $this->assertSame(1, $product->images()->count());
    }

    public function test_pictures_are_compressed_to_webp_unless_the_owner_switches_it_off(): void
    {
        if (! ImageStore::canCompress()) {
            $this->markTestSkipped("Needs PHP's gd extension: php -d extension=gd vendor/bin/phpunit");
        }
        Storage::fake('public');
        $settings = config('shop.defaults');
        $settings['contact']['phone'] = '01712345678';
        $settings['pictures']['longest_side'] = 1200;
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $upload = function (): string {
            $form = ['title' => 'Eid', 'placement' => 'hero', 'sort' => 0, 'is_active' => 1, 'image' => UploadedFile::fake()->image('eid.jpg', 3000, 1500)];
            $this->post('/admin/banners', $form)->assertSessionHasNoErrors();

            return Banner::query()->latest('id')->value('image_path');
        };

        $path = $upload();
        $this->assertStringEndsWith('.webp', $path);
        [$width, $height, $type] = getimagesize(Storage::disk('public')->path($path));
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], [$width, $height, $type]);

        $settings['pictures']['webp'] = false;
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $path = $upload();
        $this->assertStringEndsWith('.jpg', $path);
        $this->assertSame(3000, getimagesize(Storage::disk('public')->path($path))[0]);
    }

    public function test_banner_links_stay_inside_the_shop(): void
    {
        $form = ['title' => 'Eid', 'placement' => 'hero', 'sort' => 0, 'is_active' => 1];
        foreach (['javascript:alert(1)', 'https://evil.example', '//evil.example'] as $url) {
            $this->post('/admin/banners', $form + ['url' => $url])->assertSessionHasErrors('url');
        }
        $this->post('/admin/banners', $form + ['url' => '/category/sweets'])->assertSessionHasNoErrors();
    }

    public function test_settings_are_used_straight_away(): void
    {
        $settings = config('shop.defaults');
        $settings['delivery']['local_fee'] = 80;
        $settings['payment']['cod'] = 1;
        $settings['announcement'] = ['active' => 1, 'text' => 'ঈদ অফার চলছে'];
        $this->put('/admin/settings', $settings)->assertSessionHasNoErrors();
        $this->assertSame(80, (int) app(ShopSettings::class)->get('delivery.local_fee'));
        $this->get('/')->assertOk()->assertSee('ঈদ অফার চলছে');
    }

    public function test_the_order_export_cannot_run_formulas(): void
    {
        $order = $this->placeOrder();
        $order->update(['name' => '=HYPERLINK("http://evil","x")']);
        $csv = $this->get('/admin/orders/export')->assertOk()->streamedContent();
        $this->assertStringContainsString($order->number, $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,|")=HYPERLINK/m', $csv);
    }

    public function test_expenses_are_totalled_and_managed_per_day(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $add = fn (string $day, int $amount, string $for = 'Packaging') => $this->post('/admin/expenses', ['spent_on' => $day, 'category' => $for, 'amount' => $amount]);

        $add($today, 1200)->assertRedirect("/admin/expenses?day={$today}");
        $add($today, 345, 'Courier');
        $add($yesterday, 7000, 'Rent');
        $add(now()->addDay()->toDateString(), 50)->assertSessionHasErrors('spent_on');

        $this->get('/admin/expenses')->assertOk()->assertViewHas('expenses', fn ($e) => $e->sum('amount') === 1545)->assertSee(taka(1545));
        $this->get("/admin/expenses?day={$yesterday}")->assertOk()->assertViewHas('expenses', fn ($e) => $e->sum('amount') === 7000);
        $this->get('/admin')->assertSee(taka(1545));

        $rent = Expense::query()->where('category', 'Rent')->sole();
        $this->get("/admin/expenses?edit={$rent->id}")->assertOk()->assertSee('value="7000"', false);
        $this->put("/admin/expenses/{$rent->id}", ['spent_on' => $today, 'category' => 'Rent', 'amount' => 6500])->assertSessionHasNoErrors();
        $this->get('/admin/expenses')->assertViewHas('expenses', fn ($e) => $e->sum('amount') === 8045);
        $this->delete("/admin/expenses/{$rent->id}");
        $this->get('/admin/expenses')->assertViewHas('expenses', fn ($e) => $e->sum('amount') === 1545);
        $this->get('/admin/reports')->assertViewHas('profit', fn ($p) => $p['expenses'] === 1545);
    }

    public function test_expense_types_can_be_added_renamed_and_removed(): void
    {
        $form = ['spent_on' => now()->toDateString(), 'category' => 'Tea and snacks', 'amount' => 80];
        $this->post('/admin/expenses', $form)->assertSessionHasErrors('category');

        $this->post('/admin/expense-types', ['type_name' => 'Tea and snacks'])->assertSessionHasNoErrors();
        $this->post('/admin/expense-types', ['type_name' => 'Tea and snacks'])->assertSessionHasErrors('type_name');
        $this->post('/admin/expenses', $form)->assertSessionHasNoErrors();
        $type = ExpenseType::query()->where('name', 'Tea and snacks')->sole();
        $expense = Expense::query()->sole();

        $this->put("/admin/expense-types/{$type->id}", ['type_name' => 'Tea'])->assertSessionHasNoErrors();
        $this->assertSame('Tea', $expense->refresh()->category);

        $this->delete("/admin/expense-types/{$type->id}");
        $this->assertSame('Tea', $expense->refresh()->category, 'Old expenses keep a removed type.');
        $this->post('/admin/expenses', ['category' => 'Tea'] + $form)->assertSessionHasErrors('category');
        $this->get("/admin/expenses?edit={$expense->id}")->assertOk();
        $this->put("/admin/expenses/{$expense->id}", ['category' => 'Tea', 'amount' => 90] + $form)->assertSessionHasNoErrors();
        $this->assertSame(90, $expense->refresh()->amount);
    }

    public function test_marketing_content_and_customers_can_be_managed(): void
    {
        $customer = User::factory()->create();
        $this->put("/admin/customers/{$customer->id}", ['admin_notes' => 'Calls back late', 'blocked' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($customer->refresh()->isBlocked());
        $this->post('/admin/coupons', ['code' => 'eid10', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 0, 'per_customer' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('coupons', ['code' => 'EID10']);
        $this->post('/admin/coupons', ['code' => 'BAD', 'type' => 'percent', 'value' => 101, 'min_subtotal' => 0, 'per_customer' => 1, 'is_active' => 1])->assertSessionHasErrors('value');
        $this->post('/admin/expenses', ['spent_on' => now()->toDateString(), 'category' => 'Packaging', 'amount' => 500])->assertSessionHasNoErrors();
        $this->post('/admin/categories', ['name' => 'ডাল', 'slug' => 'dal', 'sort' => 5, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/pages', ['title' => 'FAQ', 'slug' => 'faq', 'body' => 'Text', 'sort' => 1, 'is_published' => 1, 'in_footer' => 1])->assertSessionHasNoErrors();
        $this->get('/page/faq')->assertOk();
        $variant = ProductVariant::factory()->create(['stock' => 1]);
        $this->put("/admin/inventory/{$variant->id}", ['stock' => 40, 'low_stock' => 5])->assertSessionHasNoErrors();
        $this->assertSame(40, $variant->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['variant_id' => $variant->id, 'change' => 39]);
    }
}
