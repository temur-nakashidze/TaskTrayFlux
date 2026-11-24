<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Models\QuizAttemptAnswer;
use App\Modules\Quiz\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizAttemptAnswer>
 */
class QuizAttemptAnswerFactory extends Factory
{
    protected $model = QuizAttemptAnswer::class;

    public function definition(): array
    {
        return [
            'attempt_id' => QuizAttempt::factory(),
            'question_id' => QuizQuestion::factory(),
            'selected_key' => 'A',
            'answer_text' => null,
            'is_correct' => true,
            'score' => null,
            'feedback' => null,
            'missing_points' => null,
        ];
    }

    public function mcq(string $selectedKey = 'A', bool $isCorrect = true): static
    {
        return $this->state(fn () => [
            'selected_key' => $selectedKey,
            'answer_text' => null,
            'is_correct' => $isCorrect,
            'score' => $isCorrect ? 1 : 0,
            'missing_points' => $isCorrect ? null : ['Review the key concept.'],
        ]);
    }

    public function open(string $answerText = 'A short answer'): static
    {
        return $this->state(fn () => [
            'selected_key' => null,
            'answer_text' => $answerText,
            'is_correct' => null,
            'score' => 8.0,
            'feedback' => 'Good answer.',
        ]);
    }
}
