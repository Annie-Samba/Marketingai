<?php
// database/migrations/2024_01_01_000005_create_data_sources_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('data_sources', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->string('platform', 50);
        $table->string('status', 50);
        $table->text('credentials')->nullable(); // Will be encrypted in model
        $table->timestamp('last_sync_at')->nullable();
        $table->json('sync_errors')->nullable();
        $table->timestamps();
        
        $table->unique(['user_id', 'platform']);
    });
}

public function down(): void
{
    Schema::dropIfExists('data_sources');
}
};