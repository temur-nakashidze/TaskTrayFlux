<?php

namespace App\Modules\Notes\Models;

use App\Models\User;
use App\Modules\Notes\Database\Factories\NoteFolderFactory;
use App\Modules\Notes\Observers\NoteFolderObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (NoteFolder $folder): void {
            if ($folder->position !== null) {
                return;
            }

            $query = static::query()->where('user_id', $folder->user_id);

            $folder->parent_folder_id === null
                ? $query->whereNull('parent_folder_id')
                : $query->where('parent_folder_id', $folder->parent_folder_id);

            $folder->position = (int) ($query->max('position') ?? -1) + 1;
        });
    }

    /**
     * @param  Builder<NoteFolder>  $query
     * @return Builder<NoteFolder>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function moveToPosition(int $position): static
    {
        DB::transaction(function () use ($position): void {
            $siblingFolders = static::query()
                ->where('user_id', $this->user_id)
                ->when(
                    $this->parent_folder_id === null,
                    fn (Builder $query) => $query->whereNull('parent_folder_id'),
                    fn (Builder $query) => $query->where('parent_folder_id', $this->parent_folder_id),
                )
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'position']);
            $currentPositions = $siblingFolders->pluck('position', 'id');
            $orderedIds = $siblingFolders->pluck('id')->map(fn ($id) => (int) $id)->all();

            $orderedIds = array_values(array_filter(
                $orderedIds,
                fn (int $id): bool => $id !== $this->id,
            ));

            $index = max(0, min($position, count($orderedIds)));
            array_splice($orderedIds, $index, 0, [$this->id]);

            foreach ($orderedIds as $newPosition => $id) {
                if ((int) $currentPositions->get($id) !== $newPosition) {
                    $this->newQuery()->whereKey($id)->toBase()->update(['position' => $newPosition]);
                }
            }

            $this->position = $index;
            $this->syncOriginalAttribute('position');
        });

        return $this;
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
