<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /** A shop that opened with one main banner gets more slides after it and a side banner. A shop with banners of its own stays as it is. */
    public function up(): void
    {
        $first = DB::table('banners')->where('placement', 'hero')->get();
        if ($first->count() !== 1 || DB::table('banners')->where('placement', 'side')->exists()) {
            return;
        }

        foreach (File::json(database_path('data/slides.json')) as $slide) {
            DB::table('banners')->insert(['sort' => $first[0]->sort + $slide['sort'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()] + $slide);
        }
    }

    public function down(): void
    {
        DB::table('banners')->whereIn('title', array_column(File::json(database_path('data/slides.json')), 'title'))->delete();
    }
};
