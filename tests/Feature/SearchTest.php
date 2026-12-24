<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SearchTest extends TestCase
{
    private const FINDS = [
        'mustard-oil' => ['oil', 'OIL', 'tel', 'তেল', 'তেলের দাম', 'oil price', 'mustard', 'musterd oil', 'shorishar tel', 'sorisar tel', 'সরিষার তেল', 'সরিসার তেল', 'oi'],
        'sundarban-honey' => ['honey', 'hony', 'modhu', 'madhu', 'মধু', 'মধূ', 'khati modhu', 'সুন্দরবনের মধু', 'sundarban'],
        'rosogolla' => ['rosogolla', 'roshogolla', 'rasgulla', 'রসগোল্লা', 'রসোগোল্লা'],
        'mango-pickle' => ['achar', 'pickle', 'mango', 'aam', 'আচার', 'আমের আচার'],
    ];

    public function test_one_product_is_found_by_every_way_of_writing_it(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (self::FINDS as $slug => $searches) {
            foreach ($searches as $typed) {
                $found = $this->get('/products?q='.urlencode($typed))->assertOk()->viewData('products')->pluck('slug')->all();
                $this->assertSame([$slug], $found, "Searching for \"{$typed}\"");
            }
        }
    }

    public function test_unknown_words_find_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (['laptop', '%', '!!!', 'তরমুজ'] as $typed) {
            $this->get('/products?q='.urlencode($typed))->assertOk()->assertViewHas('products', fn ($p) => $p->isEmpty());
        }
    }

    public function test_the_admin_product_list_uses_the_same_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->staff()->create())->get('/admin/products?q=tel')->assertOk()
            ->assertViewHas('products', fn ($p) => $p->pluck('slug')->all() === ['mustard-oil']);
    }
}
