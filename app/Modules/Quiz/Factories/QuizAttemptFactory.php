<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Enums\AttemptStatus;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    protected $model = QuizAttempt::class;

    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'user_id' => Factory::factoryForModel((string) config('auth.providers.users.model')),
            'status' => AttemptStatus::InProgress->value,
            'started_at' => now(),
            'submitted_at' => null,
            'score_percent' => null,
            'mcq_correct' => null,
            'mcq_total' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::InProgress->value,
            'submitted_at' => null,
        ]);
    }

    public function submitted(): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }

    public function graded(): static
    {
        return $this->state(fn () => [
            'status' => AttemptStatus::Graded->value,
            'submitted_at' => now(),
        ]);
    }
}
