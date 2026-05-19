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
        Schema::table('import_logs', function (Blueprint $table) {
            $table->unsignedInteger('rows_processed')->default(0)->change();
            $table->unsignedInteger('rows_failed')->default(0)->change();
            $table->unsignedInteger('progress')->default(0)->change();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // no-op (rollback not required for lab)
    }

};
