<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Starting content for a new shop. Safe to run again: anything already in the
 * database is left as it is. It creates no login. Use `php artisan shop:owner`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogueSeeder::class, ContentSeeder::class, FaqSeeder::class]);
    }
}
