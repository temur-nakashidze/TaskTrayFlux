<?php

namespace App\Modules\Notes\Integrations\Quiz;

use App\Modules\Notes\Models\Note;
use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Contracts\QuizSourceRepository;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class NoteQuizSourceRepository implements QuizSourceRepository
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
        $query = Note::query()->where('user_id', $user->getAuthIdentifier());
        $term = trim($term);

        if ($term !== '') {
            $query->where(static function (Builder $query) use ($term): void {
                $query->where('title', 'like', '%'.$term.'%')
                    ->orWhere('body', 'like', '%'.$term.'%');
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
