<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type');                 // sales | inventory | customers | financial | courier | returns | custom
            $table->string('format')->default('pdf'); // pdf | excel | csv
            $table->json('params')->nullable();
            $table->string('frequency')->nullable(); // null = generated; daily/weekly/monthly = scheduled
            $table->date('next_run')->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'frequency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
    }
};
