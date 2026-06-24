<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('order_number');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->string('source')->default('manual');
            $table->string('status')->default('pending')->index();

            // Shipping snapshot (denormalised so order history is stable).
            $table->string('shipping_name')->nullable();
            $table->string('shipping_phone')->nullable();
            $table->string('shipping_address')->nullable();
            $table->string('shipping_city')->nullable();

            // Money
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('shipping_charge', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('advance_paid', 12, 2)->default(0);

            // Delivery / settlement (filled when delivered)
            $table->decimal('final_collected_amount', 12, 2)->nullable();
            $table->string('payment_method')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('courier_name')->nullable();
            $table->decimal('delivery_charge', 12, 2)->nullable();
            $table->string('tracking_number')->nullable();

            // Workflow notes
            $table->text('hold_note')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['company_id', 'order_number']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
