<?php

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Loads the categories and products in database/data/catalogue.json. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $data = File::json(database_path('data/catalogue.json'), JSON_THROW_ON_ERROR);

        foreach ($data['categories'] as $category) {
            Category::query()->firstOrCreate(['slug' => $category['slug']], $category);
        }

        $categories = Category::query()->pluck('id', 'slug');

        foreach ($data['products'] as $row) {
            DB::transaction(fn () => $this->product($row, $categories[$row['category']]));
        }
    }

    /** @param  array<string, mixed>  $row */
    private function product(array $row, int $categoryId): void
    {
        $product = Product::query()->firstOrCreate(
            ['slug' => $row['slug']],
            Arr::except($row, ['category', 'variants']) + [
                'category_id' => $categoryId,
                'status' => ProductStatus::Published,
                'is_featured' => true,
            ],
        );

        if ($product->wasRecentlyCreated) {
            $product->variants()->createMany($row['variants']);
        }
    }
}
