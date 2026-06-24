<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2)->default(0);
            $table->unsignedInteger('months')->default(1);
            $table->string('status')->default('pending'); // pending | paid | failed | cancelled
            $table->string('gateway')->default('manual');  // sslcommerz | manual
            $table->string('tran_id')->nullable();          // our unique transaction ref
            $table->string('gateway_ref')->nullable();      // gateway val_id / bank_tran_id
            $table->string('payment_note')->nullable();     // manual: customer's ref
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
