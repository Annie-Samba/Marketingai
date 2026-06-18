<?php
// database/migrations/2024_01_01_000007_create_embeddings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
/**
 * MySQL doesn't have native vector type like PostgreSQL's pgvector
 * We'll store embeddings as JSON and handle similarity in application
 */
public function up(): void
{
    Schema::create('embeddings', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->string('source_type', 50); // campaign, report, insight
        $table->unsignedBigInteger('source_id');
        $table->text('content');
        $table->json('metadata');
        // Store embedding as JSON array (1536 dimensions for OpenAI)
        $table->json('embedding')->nullable();
        $table->timestamps();
        
        $table->index(['source_type', 'source_id']);
        $table->index(['user_id', 'source_type']);
    });
}

public function down(): void
{
    Schema::dropIfExists('embeddings');
}
};