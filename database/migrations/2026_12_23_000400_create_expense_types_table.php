<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40)->unique();
            $table->timestamps();
        });

        // A starting list. The owner changes it in Admin > Expenses.
        DB::table('expense_types')->insert(array_map(
            fn (string $name) => ['name' => $name, 'created_at' => now(), 'updated_at' => now()],
            ['Packaging', 'Courier', 'Advertising', 'Salary', 'Rent', 'Utilities', 'Purchase', 'Other'],
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_types');
    }
};
