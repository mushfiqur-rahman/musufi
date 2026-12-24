<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            // Where a website order came from. Empty for orders typed in by staff.
            $table->string('ip', 45)->nullable()->after('source');
            // What the daily limit counts by. See App\Support\Visitor::network().
            $table->string('ip_network', 45)->nullable()->after('ip');
            $table->string('user_agent')->nullable()->after('ip_network');
            $table->index(['ip_network', 'created_at']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            // staff, customer or guest, as it was at that moment.
            $table->string('actor', 10)->default('staff')->after('user_id')->index();
            $table->string('user_agent')->nullable()->after('ip');
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('name', 40)->unique();
            $table->json('permissions');
            $table->timestamps();
        });

        // The starting roles. The owner changes them in Admin > Roles.
        $orders = ['orders.view', 'orders.manage', 'customers.view', 'products.view'];
        $content = ['products.view', 'products.manage', 'content.manage'];
        foreach ([
            ['owner', 'Owner', []], // Always allowed everything, see App\Models\Role.
            ['manager', 'Manager', [...$orders, 'customers.manage', 'products.manage', 'marketing.manage', 'content.manage', 'finance.manage', 'activity.view']],
            ['order_staff', 'Order staff', $orders],
            ['content_editor', 'Content editor', $content],
        ] as [$slug, $name, $permissions]) {
            DB::table('roles')->insert(['slug' => $slug, 'name' => $name, 'permissions' => json_encode($permissions), 'created_at' => now(), 'updated_at' => now()]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('role')->references('slug')->on('roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropForeign(['role']));
        Schema::dropIfExists('roles');
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['actor']);
            $table->dropColumn(['actor', 'user_agent']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['ip_network', 'created_at']);
            $table->dropColumn(['email', 'ip', 'ip_network', 'user_agent']);
        });
    }
};
