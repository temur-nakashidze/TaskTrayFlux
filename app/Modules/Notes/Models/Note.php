<?php

namespace App\Modules\Notes\Models;

use App\Models\User;
use App\Modules\Notes\Concerns\HasPosition;
use App\Modules\Notes\Database\Factories\NoteFactory;
use App\Modules\Notes\Observers\NoteObserver;
use App\Modules\Quiz\Concerns\HasQuizzes;
use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Shared\Tagging\Concerns\HasTags;
use App\Modules\Shared\Tagging\Contracts\Taggable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $folder_id
 * @property int $position
 * @property string $title
 * @property string|null $body
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'folder_id', 'title', 'body'])]
#[ObservedBy([NoteObserver::class])]
#[UseFactory(NoteFactory::class)]
class Note extends Model implements QuizSource, Taggable
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use HasPosition;
    use HasQuizzes;
    use HasTags;
    use SoftDeletes;

    /**
     * @param  Builder<Note>  $query
     * @return Builder<Note>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderByDesc('updated_at')->orderByDesc('id');
    }

    /** @return list<string> */
    protected function positionGroupColumns(): array
    {
        return ['user_id', 'folder_id'];
    }

    /** @return BelongsTo<NoteFolder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(NoteFolder::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tagModule(): string
    {
        return 'notes';
    }

    public function tagOwnerId(): int
    {
        return (int) $this->user_id;
    }

    public function quizSourceTitle(): string
    {
        return $this->title;
    }

    public function quizSourceMarkdown(): string
    {
        return (string) $this->body;
    }

    public function quizSourceUrl(): string
    {
        return route('notes.show', $this, absolute: false);
    }
}
