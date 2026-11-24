<?php

namespace App\Modules\Notes\Models;

use App\Models\User;
use App\Modules\Notes\Concerns\HasPosition;
use App\Modules\Notes\Database\Factories\NoteFolderFactory;
use App\Modules\Notes\Observers\NoteFolderObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $parent_folder_id
 * @property string $name
 * @property int|null $position
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'parent_folder_id', 'name'])]
#[ObservedBy([NoteFolderObserver::class])]
#[UseFactory(NoteFolderFactory::class)]
class NoteFolder extends Model
{
    /** @use HasFactory<NoteFolderFactory> */
    use HasFactory;

    use HasPosition;
    use SoftDeletes;

    /**
     * @param  Builder<NoteFolder>  $query
     * @return Builder<NoteFolder>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    #[Scope]
    protected function trashedRoots(Builder $query): void
    {
        $query
            ->onlyTrashed()
            ->whereDoesntHave('parentFolder', fn (Builder $query) => $query->onlyTrashed());
    }

    /** @return list<string> */
    protected function positionGroupColumns(): array
    {
        return ['user_id', 'parent_folder_id'];
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'folder_id');
    }

    /**
     * @return HasMany<NoteFolder, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(NoteFolder::class, 'parent_folder_id');
    }

    /**
     * @return BelongsTo<NoteFolder, $this>
     */
    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(NoteFolder::class, 'parent_folder_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
