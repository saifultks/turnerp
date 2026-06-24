<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('couriers', function (Blueprint $table) {
            $table->string('service_type')->default('regular')->after('type');
            $table->string('email')->nullable()->after('phone');
            $table->string('website')->nullable()->after('email');
            $table->string('coverage_area')->nullable()->after('address');
            $table->unsignedInteger('districts_covered')->nullable()->after('coverage_area');
            $table->string('delivery_time')->nullable()->after('districts_covered');
            $table->boolean('cod_support')->default(true)->after('delivery_time');
            $table->decimal('max_cod_amount', 12, 2)->nullable()->after('cod_support');
            $table->string('weight_limit')->nullable()->after('max_cod_amount');
            $table->string('pickup_time')->nullable()->after('weight_limit');
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->dateTime('remitted_at')->nullable()->after('delivered_at'); // COD paid back to merchant
        });

        Schema::create('pickup_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('pickup_date');
            $table->string('address')->nullable();
            $table->unsignedInteger('items_count')->default(1);
            $table->string('status')->default('requested'); // requested | scheduled | picked | cancelled
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_requests');
        Schema::table('shipments', fn (Blueprint $t) => $t->dropColumn('remitted_at'));
        Schema::table('couriers', function (Blueprint $table) {
            $table->dropColumn(['service_type', 'email', 'website', 'coverage_area', 'districts_covered', 'delivery_time', 'cod_support', 'max_cod_amount', 'weight_limit', 'pickup_time']);
        });
    }
};
