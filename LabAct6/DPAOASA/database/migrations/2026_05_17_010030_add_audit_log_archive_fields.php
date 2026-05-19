<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
            $table->json('metadata')->nullable()->after('new_values');
            $table->string('checksum', 128)->nullable()->after('metadata');
            $table->timestamp('archived_at')->nullable()->after('updated_at');
            $table->index('uuid');
            $table->index('archived_at');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['uuid']);
            $table->dropIndex(['archived_at']);
            $table->dropColumn(['uuid', 'metadata', 'checksum', 'archived_at']);
        });
    }
};
