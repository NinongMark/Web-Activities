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
        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('format', 50)->nullable();
            $table->string('filename', 255)->nullable();
            $table->json('filters')->nullable();
            $table->string('status')->default('queued');
            $table->unsignedInteger('progress')->default(0);
            $table->string('download_path', 500)->nullable();
            $table->unsignedInteger('rows_exported')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('columns')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status']);

        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('export_logs');
    }

};
