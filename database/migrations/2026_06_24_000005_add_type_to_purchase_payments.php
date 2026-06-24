<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_payments', function (Blueprint $table) {
            $table->string('type', 20)->default('payment')->after('vendor_id');
            $table->unsignedBigInteger('purchase_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_payments', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->unsignedBigInteger('purchase_id')->nullable(false)->change();
        });
    }
};
