<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Models\User;
use App\Modules\Quiz\Factories\QuizFolderFactory;
use App\Modules\Shared\Enums\PaletteColor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $parent_folder_id
 * @property string $name
 * @property PaletteColor|null $color
 * @property int $position
 */
#[Fillable(['user_id', 'parent_folder_id', 'name', 'color', 'position'])]
#[UseFactory(QuizFolderFactory::class)]
class QuizFolder extends Model
{
    /** @use HasFactory<QuizFolderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['color' => PaletteColor::class];
    }

    /**
     * @param  Builder<QuizFolder>  $query
     * @return Builder<QuizFolder>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'folder_id');
    }

    /** @return HasMany<QuizFolder, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_folder_id');
    }

    /** @return BelongsTo<QuizFolder, $this> */
    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_folder_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moveToPosition(int $position): static
    {
        DB::transaction(function () use ($position): void {
            $siblingsQuery = self::query()->where('user_id', $this->user_id);
            $this->parent_folder_id === null
                ? $siblingsQuery->whereNull('parent_folder_id')
                : $siblingsQuery->where('parent_folder_id', $this->parent_folder_id);

            $siblings = $siblingsQuery->ordered()->lockForUpdate()->get(['id', 'position']);
            $currentPositions = $siblings->pluck('position', 'id');
            $orderedIds = $siblings->pluck('id')->map(fn (int|string $id): int => (int) $id)->all();
            $orderedIds = array_values(array_filter($orderedIds, fn (int $id): bool => $id !== (int) $this->getKey()));
            $index = max(0, min($position, count($orderedIds)));

            array_splice($orderedIds, $index, 0, [(int) $this->getKey()]);

            foreach ($orderedIds as $newPosition => $id) {
                if ((int) $currentPositions->get($id) !== $newPosition) {
                    self::query()->whereKey($id)->toBase()->update(['position' => $newPosition]);
                }
            }

            $this->position = $index;
            $this->syncOriginalAttribute('position');
        });

        return $this;
    }
}
