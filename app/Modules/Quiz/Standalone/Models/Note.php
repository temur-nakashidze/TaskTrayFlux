<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Standalone\Models;

use App\Modules\Quiz\Concerns\HasQuizzes;
use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Standalone\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @use HasFactory<NoteFactory> */
#[Fillable(['user_id', 'title', 'content', 'content_hash'])]
#[UseFactory(NoteFactory::class)]
class Note extends Model implements QuizSource
{
    use HasFactory;
    use HasQuizzes;

    protected $table = 'standalone_notes';

    public function user(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'));
    }

    public function quizSourceTitle(): string
    {
        return $this->title;
    }

    public function quizSourceMarkdown(): string
    {
        return $this->content;
    }

    public function quizSourceUrl(): string
    {
        return route('quiz.notes.show', ['note' => $this->getKey()], absolute: false);
    }

    protected static function booted(): void
    {
        static::saving(static function (self $note): void {
            $note->setAttribute('content_hash', hash('sha256', (string) $note->getAttribute('content')));
        });
    }
}
