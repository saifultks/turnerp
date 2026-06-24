<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->string('category')->default('website')->after('company_id');
            $table->text('credentials')->nullable()->after('api_secret'); // encrypted JSON of provider-specific creds
            $table->string('status')->default('not_connected')->after('is_active');
            $table->foreignId('courier_id')->nullable()->after('status')->constrained()->nullOnDelete();

            $table->index(['company_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'category']);
            $table->dropConstrainedForeignId('courier_id');
            $table->dropColumn(['category', 'credentials', 'status']);
        });
    }
};
