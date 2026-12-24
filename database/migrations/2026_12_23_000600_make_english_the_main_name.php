<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The shop is in English: the main name becomes the English one, and the Bangla name the optional one. */
return new class extends Migration
{
    private const COLUMNS = ['categories' => 'name', 'products' => 'name', 'product_variants' => 'label'];

    public function up(): void
    {
        $this->swap('_en', '_bn');
    }

    public function down(): void
    {
        $this->swap('_bn', '_en');
    }

    private function swap(string $from, string $to): void
    {
        foreach (self::COLUMNS as $table => $column) {
            Schema::table($table, fn (Blueprint $t) => $t->renameColumn($column.$from, $column.$to));
            foreach (DB::table($table)->whereNotNull($column.$to)->get(['id', $column, $column.$to]) as $row) {
                DB::table($table)->where('id', $row->id)->update([$column => $row->{$column.$to}, $column.$to => $row->{$column}]);
            }
        }
    }
};
