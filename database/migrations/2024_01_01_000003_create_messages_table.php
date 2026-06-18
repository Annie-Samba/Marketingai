<?php
// database/migrations/2024_01_01_000003_create_messages_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('messages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('conversation_id')->constrained()->onDelete('cascade');
        $table->foreignId('user_id')->constrained();
        $table->enum('role', ['user', 'assistant', 'system']);
        $table->text('content');
        $table->json('metadata')->nullable();
        $table->json('sources')->nullable();
        $table->decimal('response_time', 5, 3)->nullable();
        $table->timestamps();
        
        $table->index(['conversation_id', 'created_at']);
    });
}

public function down(): void
{
    Schema::dropIfExists('messages');
}
};