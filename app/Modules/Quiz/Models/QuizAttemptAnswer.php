<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Modules\Quiz\Factories\QuizAttemptAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @use HasFactory<QuizAttemptAnswerFactory> */
#[Fillable([
    'attempt_id',
    'question_id',
    'selected_key',
    'answer_text',
    'is_correct',
    'score',
    'feedback',
    'missing_points',
])]
#[UseFactory(QuizAttemptAnswerFactory::class)]
class QuizAttemptAnswer extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'score' => 'decimal:1',
            'missing_points' => 'array',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'question_id');
    }
}
