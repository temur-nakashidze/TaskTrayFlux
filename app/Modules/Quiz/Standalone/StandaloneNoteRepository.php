<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Standalone;

use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Contracts\QuizSourceRepository;
use App\Modules\Quiz\Standalone\Models\Note;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StandaloneNoteRepository implements QuizSourceRepository
{
    public function morphAlias(): string
    {
        return 'note';
    }

    /**
     * @return Collection<int, QuizSource>
     */
    public function search(Authenticatable $user, string $term = '', int $limit = 20): Collection
    {
        $query = Note::query()
            ->where('user_id', $user->getAuthIdentifier());

        $term = trim($term);

        if ($term !== '') {
            $query->where(static function (Builder $query) use ($term): void {
                $query->where('title', 'like', '%'.$term.'%')
                    ->orWhere('content', 'like', '%'.$term.'%');
            });
        }

        return $query
            ->orderBy('title')
            ->orderBy('id')
            ->limit(max(0, $limit))
            ->get();
    }

    public function find(Authenticatable $user, int|string $id): ?QuizSource
    {
        return Note::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->whereKey($id)
            ->first();
    }
}
