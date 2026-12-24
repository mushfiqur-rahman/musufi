<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customers who sign in with a mobile code or Google may have no password, and with a code no email either. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            // The number a code was sent to. "phone" is only what the customer typed, so it never signs anyone in by itself.
            $table->string('verified_phone', 11)->nullable()->unique()->after('phone');
            $table->string('google_id')->nullable()->unique()->after('verified_phone');
        });
    }

    /** Email and password stay optional: accounts without them could not be kept otherwise. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['verified_phone']);
            $table->dropUnique(['google_id']);
            $table->dropColumn(['verified_phone', 'google_id']);
        });
    }
};
