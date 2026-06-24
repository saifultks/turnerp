<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dateTime('next_follow_up_at')->nullable()->after('assigned_to');
            $table->dateTime('last_contacted_at')->nullable()->after('next_follow_up_at');
            $table->index(['company_id', 'next_follow_up_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'next_follow_up_at']);
            $table->dropColumn(['next_follow_up_at', 'last_contacted_at']);
        });
    }
};
