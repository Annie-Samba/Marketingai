<?php
// database/migrations/2024_01_01_000004_create_campaigns_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('campaigns', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->string('external_id', 100);
        $table->string('platform', 50);
        $table->string('name');
        $table->string('status', 50);
        $table->decimal('budget', 12, 2);
        $table->decimal('spend', 12, 2)->default(0);
        $table->integer('impressions')->default(0);
        $table->integer('clicks')->default(0);
        $table->integer('conversions')->default(0);
        $table->decimal('ctr', 5, 2)->default(0);
        $table->decimal('cpc', 8, 2)->default(0);
        $table->decimal('cpa', 8, 2)->default(0);
        $table->json('raw_data')->nullable();
        $table->timestamp('platform_created_at')->nullable();
        $table->timestamp('last_synced_at')->nullable();
        $table->timestamps();
        $table->softDeletes();
        
        $table->unique(['external_id', 'platform']);
        $table->index(['user_id', 'platform', 'status']);
        $table->index('last_synced_at');
    });
}

public function down(): void
{
    Schema::dropIfExists('campaigns');
}
};