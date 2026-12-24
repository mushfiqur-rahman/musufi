<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ways to pay that the owner adds by hand, such as Rocket or a bank account.
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 40);
            $table->string('number', 60);
            $table->string('details', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway', 20)->default('paystation')->after('order_id');
            // The payment company's own number for this try. bKash and shurjoPay need it later.
            $table->string('gateway_ref', 100)->nullable()->index()->after('invoice');
            // Two companies may use the same transaction number.
            $table->unique(['gateway', 'trx_id']);
            $table->dropUnique(['trx_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            // What the customer saw at checkout, so an old order stays right when the owner renames it.
            $table->string('payment_name', 60)->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('payment_name'));
        Schema::table('payments', function (Blueprint $table) {
            $table->unique(['trx_id']);
            $table->dropUnique(['gateway', 'trx_id']);
            $table->dropIndex(['gateway_ref']);
            $table->dropColumn(['gateway', 'gateway_ref']);
        });
        Schema::dropIfExists('payment_accounts');
    }
};
