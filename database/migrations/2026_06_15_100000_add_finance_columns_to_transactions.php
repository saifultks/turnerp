<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('txn_no')->nullable()->after('id');
            $table->string('account')->nullable()->after('category');
            $table->string('to_account')->nullable()->after('account');
            $table->string('payment_method')->nullable()->after('payee');
            $table->string('status')->default('completed')->after('payment_method');
            $table->index(['company_id', 'txn_no']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'txn_no']);
            $table->dropColumn(['txn_no', 'account', 'to_account', 'payment_method', 'status']);
        });
    }
};
