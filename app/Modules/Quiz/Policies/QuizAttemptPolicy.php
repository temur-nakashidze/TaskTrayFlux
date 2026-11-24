<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Policies;

use App\Modules\Quiz\Models\QuizAttempt;
use Illuminate\Contracts\Auth\Authenticatable;

class QuizAttemptPolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return true;
    }

    public function view(Authenticatable $user, QuizAttempt $quizAttempt): bool
    {
        return $this->owns($user, $quizAttempt->user_id);
    }

    public function create(Authenticatable $user): bool
    {
        return true;
    }

    public function update(Authenticatable $user, QuizAttempt $quizAttempt): bool
    {
        return $this->owns($user, $quizAttempt->user_id);
    }

    public function delete(Authenticatable $user, QuizAttempt $quizAttempt): bool
    {
        return $this->owns($user, $quizAttempt->user_id);
    }

    private function owns(Authenticatable $user, int|string|null $ownerId): bool
    {
        return $ownerId !== null && (string) $user->getAuthIdentifier() === (string) $ownerId;
    }
}
