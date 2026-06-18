<?php
// database/migrations/2024_01_01_000002_create_conversations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('conversations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');
        $table->string('title')->nullable();
        $table->string('session_id', 100)->unique();
        $table->json('context')->nullable();
        $table->timestamp('last_activity_at');
        $table->timestamps();
        $table->softDeletes();
        
        $table->index(['user_id', 'last_activity_at']);
        $table->index('session_id');
    });
}

public function down(): void
{
    Schema::dropIfExists('conversations');
}
};