<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('status', 20)->default('pending');
            $table->text('error_message')->nullable();
            $table->nullableMorphs('source');
            $table->string('source_title');
            $table->longText('source_content');
            $table->char('source_hash', 64);
            $table->json('settings');
            $table->string('model')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quiz_quizzes')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type', 20);
            $table->string('difficulty', 20);
            $table->text('text');
            $table->json('options')->nullable();
            $table->string('correct_key')->nullable();
            $table->text('reference_answer')->nullable();
            $table->json('rubric')->nullable();
            $table->text('explanation');
            $table->string('source_heading')->nullable();
            $table->text('source_quote')->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'position']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quiz_quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at');
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('score_percent', 5, 2)->nullable();
            $table->unsignedInteger('mcq_correct')->nullable();
            $table->unsignedInteger('mcq_total')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_attempt_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('selected_key')->nullable();
            $table->text('answer_text')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 4, 1)->nullable();
            $table->text('feedback')->nullable();
            $table->json('missing_points')->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });

        Schema::create('quiz_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('defaults');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_settings');
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quiz_quizzes');
    }
};
