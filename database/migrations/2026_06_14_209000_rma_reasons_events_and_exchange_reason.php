<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exchanges', function (Blueprint $table) {
            $table->string('reason')->nullable()->after('quantity');
        });

        Schema::create('return_reasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('applies_to')->default('both'); // return | exchange | both
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Polymorphic status-history + notes timeline for returns and exchanges.
        Schema::create('rma_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->morphs('eventable');
            $table->string('type')->default('status'); // status | note
            $table->string('status')->nullable();
            $table->text('body')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rma_events');
        Schema::dropIfExists('return_reasons');
        Schema::table('exchanges', fn (Blueprint $t) => $t->dropColumn('reason'));
    }
};
