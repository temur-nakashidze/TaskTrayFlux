<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_folder_id')->nullable()->constrained('quiz_folders')->nullOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'parent_folder_id', 'position']);
        });

        Schema::table('quiz_quizzes', function (Blueprint $table): void {
            $table->foreignId('folder_id')->nullable()->after('user_id')->constrained('quiz_folders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quiz_quizzes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('folder_id');
        });

        Schema::dropIfExists('quiz_folders');
    }
};
