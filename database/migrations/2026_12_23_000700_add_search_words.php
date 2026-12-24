<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Other words customers type to find a product or a category, such as "tel" for oil. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'products'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->string('search_words', 500)->nullable()->after('name_bn'));
        }
    }

    public function down(): void
    {
        foreach (['categories', 'products'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('search_words'));
        }
    }
};
