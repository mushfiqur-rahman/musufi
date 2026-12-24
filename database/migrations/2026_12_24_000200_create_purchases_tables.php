<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Goods bought to sell again: from whom, how many, and what they really cost. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('bought_on')->index();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            // Copied from the product, so an old purchase still reads well after the product is gone.
            $table->string('item', 210);
            $table->unsignedInteger('qty');
            $table->unsignedInteger('unit_cost');
            // Transport, labour and packing for the whole purchase.
            $table->unsignedInteger('extra_cost')->default(0);
            $table->string('note', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_resale')->default(false)->after('is_combo');
            // How far the product can travel. See App\Enums\DeliveryZone.
            $table->string('reach', 10)->default('country')->after('is_resale');
        });

        // Goods bought to sell again are written under Purchases. As an expense they would be counted twice.
        DB::table('expense_types')->where('name', 'Purchase')->update(['name' => 'Ingredients']);
    }

    public function down(): void
    {
        DB::table('expense_types')->where('name', 'Ingredients')->update(['name' => 'Purchase']);
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['is_resale', 'reach']));
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('suppliers');
    }
};
