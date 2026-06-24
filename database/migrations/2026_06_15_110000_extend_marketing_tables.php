<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_campaigns', function (Blueprint $table) {
            $table->string('audience_type')->default('b2c')->after('segment'); // b2c | b2b
            $table->unsignedInteger('delivered')->default(0)->after('recipients');
            $table->unsignedInteger('opened')->default(0)->after('delivered');
            $table->unsignedInteger('clicked')->default(0)->after('opened');
            $table->unsignedInteger('conversions')->default(0)->after('clicked');
            $table->dateTime('scheduled_at')->nullable()->after('sent_at');
        });

        Schema::table('marketing_contacts', function (Blueprint $table) {
            $table->string('type')->default('b2c')->after('email'); // b2c | b2b
            $table->boolean('subscribed')->default(true)->after('type');
            $table->string('source')->nullable()->after('subscribed');
        });

        Schema::create('marketing_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('channel')->default('email');
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('marketing_automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('trigger'); // new_customer | abandoned_cart | post_purchase | win_back | birthday
            $table->string('channel')->default('email');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('triggered_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_automations');
        Schema::dropIfExists('marketing_templates');
        Schema::table('marketing_campaigns', function (Blueprint $table) {
            $table->dropColumn(['audience_type', 'delivered', 'opened', 'clicked', 'conversions', 'scheduled_at']);
        });
        Schema::table('marketing_contacts', function (Blueprint $table) {
            $table->dropColumn(['type', 'subscribed', 'source']);
        });
    }
};
