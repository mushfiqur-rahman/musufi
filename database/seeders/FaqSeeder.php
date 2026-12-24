<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** First questions for /faq. They repeat what the information pages say, so change both together. */
class FaqSeeder extends Seeder
{
    public function run(): void
    {
        if (Faq::query()->exists()) {
            return;
        }
        foreach (File::json(database_path('data/faqs.json'), JSON_THROW_ON_ERROR) as $sort => $faq) {
            Faq::query()->create($faq + ['sort' => $sort, 'is_published' => true]);
        }
    }
}
