<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Modules\Quiz\Enums\AttemptStatus;
use App\Modules\Quiz\Enums\QuizStatus;
use App\Modules\Quiz\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** @use HasFactory<QuizFactory> */
#[Fillable([
    'user_id',
    'folder_id',
    'title',
    'status',
    'error_message',
    'source_title',
    'source_content',
    'source_hash',
    'settings',
    'model',
])]
#[UseFactory(QuizFactory::class)]
class Quiz extends Model
{
    use HasFactory;

    protected $table = 'quiz_quizzes';

    protected $attributes = [
        'status' => QuizStatus::Pending->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => QuizStatus::class,
            'settings' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'));
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(QuizFolder::class, 'folder_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function latestGradedAttempt(): HasOne
    {
        return $this->hasOne(QuizAttempt::class)
            ->where('status', AttemptStatus::Graded->value)
            ->latestOfMany('submitted_at');
    }

    public function latestAttempt(): HasOne
    {
        return $this->hasOne(QuizAttempt::class)->latestOfMany('started_at');
    }

    protected static function booted(): void
    {
        static::creating(static function (self $quiz): void {
            if ($quiz->getAttribute('settings') === null) {
                $quiz->setAttribute('settings', config('quiz.defaults', []));
            }
        });
    }
}
