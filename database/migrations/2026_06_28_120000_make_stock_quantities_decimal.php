<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock and order-line quantities move from integer to decimal(12,3) so the
     * ERP can sell by weight (kg/grams). A `stock_committed` flag on orders lets
     * us deduct stock at order-entry time and reverse it cleanly on cancel/edit
     * without double-counting.
     */
    public function up(): void
    {
        Schema::table('inventory_stocks', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->default(0)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->change();
            $table->decimal('balance_after', 12, 3)->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('quantity', 12, 3)->default(1)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('stock_committed')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_stocks', function (Blueprint $table) {
            $table->integer('quantity')->default(0)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->integer('quantity')->change();
            $table->integer('balance_after')->change();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('stock_committed');
        });
    }
};
