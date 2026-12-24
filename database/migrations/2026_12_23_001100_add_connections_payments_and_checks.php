<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keys of outside services, typed in by the owner. See App\Services\Connections.
        Schema::create('connections', function (Blueprint $table) {
            $table->string('service', 20)->primary();
            $table->boolean('is_active')->default(false);
            // Encrypted with APP_KEY, so a copy of the database does not give the keys away.
            $table->text('secrets');
            $table->timestamp('worked_at')->nullable();
            $table->string('problem', 200)->nullable();
            $table->timestamps();
        });

        // Every try to pay online. One order can have several.
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // What the payment company calls this try. Never used twice.
            $table->string('invoice', 40)->unique();
            $table->unsignedInteger('amount');
            $table->boolean('is_test')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->string('trx_id', 60)->nullable()->unique();
            $table->string('method', 30)->nullable();
            $table->timestamps();
            $table->index(['paid_at', 'created_at']);
        });

        // What couriers say about a phone number. Kept, because each question counts against the daily limit.
        Schema::create('courier_checks', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 11)->unique();
            $table->string('risk', 10);
            $table->unsignedInteger('total');
            $table->unsignedInteger('delivered');
            $table->unsignedInteger('failed');
            $table->json('couriers');
            $table->json('reasons');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // Facebook's own numbers for this browser. Empty unless the visitor agreed to ad cookies.
            $table->json('ad_ids')->nullable();
            $table->timestamp('sale_reported_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['ad_ids', 'sale_reported_at']));
        Schema::dropIfExists('courier_checks');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('connections');
    }
};
