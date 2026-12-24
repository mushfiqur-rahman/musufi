<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 80);
            $table->string('name_en', 80)->nullable();
            $table->string('blurb', 160)->nullable();
            $table->text('intro')->nullable();
            $table->string('policy', 200)->nullable();
            $table->json('faq')->nullable();
            $table->string('art', 20)->nullable();
            $table->smallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('name_en', 120)->nullable();
            $table->string('short', 160)->nullable();
            $table->string('badge', 40)->nullable();
            $table->text('summary')->nullable();
            $table->string('origin', 120)->nullable();
            $table->json('facts')->nullable();
            $table->json('sections')->nullable();
            $table->json('faq')->nullable();
            $table->string('art', 20)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->smallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['status', 'sort']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->string('label_en', 80)->nullable();
            // Money is always whole taka.
            $table->unsignedInteger('price');
            $table->unsignedInteger('compare_at')->nullable();
            $table->unsignedInteger('cost')->nullable();
            $table->string('sku', 40)->nullable()->unique();
            // Null means stock is not tracked, so the size is always orderable.
            $table->integer('stock')->nullable();
            $table->unsignedInteger('low_stock')->default(5);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt', 160)->nullable();
            $table->smallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        foreach (['wishlists', 'product_images', 'product_variants', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
