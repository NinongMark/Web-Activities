<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_review_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->onDelete('cascade');
            $table->string('sentiment'); // positive, negative, neutral
            $table->decimal('sentiment_score', 5, 2); // -1.00 to 1.00
            $table->text('summary')->nullable();
            $table->json('keywords')->nullable(); // extracted keywords
            $table->decimal('confidence', 5, 2); // 0.00 to 1.00
            $table->string('ai_provider'); // openai, gemini, ollama
            $table->boolean('needs_moderation')->default(false);
            $table->text('moderation_reason')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('review_id');
            $table->index('sentiment');
            $table->index('needs_moderation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_review_analyses');
    }
};