<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Enums\QuestionType;
use App\Modules\Quiz\Factories\QuizQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @use HasFactory<QuizQuestionFactory> */
#[Fillable([
    'quiz_id',
    'position',
    'type',
    'difficulty',
    'text',
    'options',
    'correct_key',
    'reference_answer',
    'rubric',
    'explanation',
    'source_heading',
    'source_quote',
])]
#[UseFactory(QuizQuestionFactory::class)]
class QuizQuestion extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'difficulty' => Difficulty::class,
            'options' => 'array',
            'rubric' => 'array',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'question_id');
    }
}
