<?php
// database/migrations/2024_01_01_000006_create_reports_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->foreignId('conversation_id')->nullable()->constrained();
        $table->string('title');
        $table->enum('type', ['campaign_summary', 'performance_analysis', 'custom']);
        $table->json('filters');
        $table->longText('content'); // Use longText for large JSON
        $table->string('file_path')->nullable();
        $table->enum('status', ['generating', 'completed', 'failed']);
        $table->timestamps();
        
        $table->index(['user_id', 'created_at']);
        $table->index('status');
    });
}

public function down(): void
{
    Schema::dropIfExists('reports');
}
};