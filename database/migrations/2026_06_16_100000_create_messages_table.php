<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 16);          // email | sms
            $table->string('provider', 40)->nullable();
            $table->string('to_address');           // phone or email
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('status', 16)->default('queued'); // sent | failed
            $table->text('error')->nullable();
            $table->json('meta')->nullable();       // order_id, campaign_id, type
            $table->timestamps();

            $table->index(['company_id', 'channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
