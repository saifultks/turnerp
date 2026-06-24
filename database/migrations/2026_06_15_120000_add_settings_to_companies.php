<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('website')->nullable()->after('email');
            $table->string('secondary_color', 16)->default('#1f2937')->after('primary_color');
            $table->json('settings')->nullable()->after('secondary_color');
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('password');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['website', 'secondary_color', 'settings']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'phone']);
        });
    }
};
