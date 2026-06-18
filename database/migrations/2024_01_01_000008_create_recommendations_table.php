<?php
// database/migrations/2024_01_01_000008_create_recommendations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('recommendations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->foreignId('campaign_id')->nullable()->constrained();
        $table->string('type', 100);
        $table->string('title');
        $table->text('description');
        $table->json('actions')->nullable();
        $table->decimal('confidence_score', 3, 2);
        $table->json('supporting_data');
        $table->enum('status', ['pending', 'accepted', 'rejected', 'implemented']);
        $table->timestamp('accepted_at')->nullable();
        $table->timestamps();
        
        $table->index(['user_id', 'status', 'created_at']);
        $table->index(['campaign_id', 'type']);
    });
}

public function down(): void
{
    Schema::dropIfExists('recommendations');
}
};