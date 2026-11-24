<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

interface QuizSourceRepository
{
    public function morphAlias(): string;

    /**
     * @return Collection<int, QuizSource>
     */
    public function search(Authenticatable $user, string $term = '', int $limit = 20): Collection;

    public function find(Authenticatable $user, int|string $id): ?QuizSource;
}
