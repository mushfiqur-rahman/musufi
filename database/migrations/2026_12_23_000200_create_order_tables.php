<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('type', 20);
            $table->unsignedInteger('value')->default(0);
            $table->unsignedInteger('min_subtotal')->default(0);
            $table->unsignedInteger('max_discount')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_customer')->default(1);
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            // Null for guest orders.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('new');
            $table->string('source', 20)->default('web');
            $table->string('name', 80);
            $table->string('phone', 11)->index();
            $table->unsignedSmallInteger('district_id');
            $table->unsignedSmallInteger('upazila_id');
            $table->string('address_line', 200);
            // The full line as it was when the order was placed, for couriers.
            $table->string('address', 400);
            $table->string('zone', 20);
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('delivery_fee');
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('coupon_code', 30)->nullable();
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->string('payment_method', 20)->default('cod');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_ref', 60)->nullable();
            $table->unsignedInteger('paid_amount')->default(0);
            $table->unsignedInteger('refund_amount')->default(0);
            $table->string('courier', 40)->nullable();
            $table->string('tracking_no', 60)->nullable();
            $table->unsignedInteger('courier_cost')->nullable();
            $table->string('customer_note', 500)->nullable();
            $table->string('admin_note', 1000)->nullable();
            $table->timestamp('delivered_at')->nullable()->index();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            // Copied from the product, so old orders never change.
            $table->string('product_name', 120);
            $table->string('variant_label', 80);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('unit_cost')->nullable();
            $table->unsignedSmallInteger('qty');
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');
            $table->string('reason', 60);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 30);
            $table->string('details', 1000);
            $table->string('status', 20)->default('pending')->index();
            $table->string('admin_note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('body', 1000);
            $table->string('status', 20)->default('pending')->index();
            $table->string('reply', 1000)->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'user_id']);
        });

        Schema::create('blocked_phones', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->unique();
            $table->string('reason', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['blocked_phones', 'reviews', 'return_requests', 'stock_movements', 'order_events', 'order_items', 'orders', 'coupons'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
