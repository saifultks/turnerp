<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Latest follow-up disposition (drives B2B follow-up queues: no_response / not_interested).
            $table->string('followup_state')->nullable()->after('last_contacted_at');
        });

        Schema::table('b2b_clients', function (Blueprint $table) {
            // Free-form grouping for imported client lists.
            $table->string('category')->nullable()->after('client_type');
            $table->index(['company_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('followup_state');
        });
        Schema::table('b2b_clients', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'category']);
            $table->dropColumn('category');
        });
    }
};
