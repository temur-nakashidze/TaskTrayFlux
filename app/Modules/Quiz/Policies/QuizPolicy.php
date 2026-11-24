<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Policies;

use App\Modules\Quiz\Models\Quiz;
use Illuminate\Contracts\Auth\Authenticatable;

class QuizPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function view(Authenticatable $user, Quiz $quiz): bool
    {
        return $this->owns($user, $quiz->user_id);
    }

    public function create(Authenticatable $user): bool
    {
        return true;
    }

    public function update(Authenticatable $user, Quiz $quiz): bool
    {
        return $this->owns($user, $quiz->user_id);
    }

    public function delete(Authenticatable $user, Quiz $quiz): bool
    {
        return $this->owns($user, $quiz->user_id);
    }

    private function owns(Authenticatable $user, int|string|null $ownerId): bool
    {
        return $ownerId !== null && (string) $user->getAuthIdentifier() === (string) $ownerId;
    }
}
