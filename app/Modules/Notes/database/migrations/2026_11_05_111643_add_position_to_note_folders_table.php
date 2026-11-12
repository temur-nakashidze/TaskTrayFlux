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
        Schema::table('note_folders', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0);
            $table->index(['user_id', 'parent_folder_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('note_folders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'parent_folder_id', 'position']);
            $table->dropColumn('position');
        });
    }
};
