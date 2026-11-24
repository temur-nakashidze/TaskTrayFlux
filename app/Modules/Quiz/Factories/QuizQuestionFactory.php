<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Enums\QuestionType;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizQuestion>
 */
class QuizQuestionFactory extends Factory
{
    protected $model = QuizQuestion::class;

    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'position' => fake()->unique()->numberBetween(1, 1000),
            'type' => QuestionType::Mcq->value,
            'difficulty' => Difficulty::Medium->value,
            'text' => fake()->sentence(),
            'options' => [
                ['key' => 'A', 'text' => fake()->sentence()],
                ['key' => 'B', 'text' => fake()->sentence()],
                ['key' => 'C', 'text' => fake()->sentence()],
                ['key' => 'D', 'text' => fake()->sentence()],
            ],
            'correct_key' => 'A',
            'reference_answer' => null,
            'rubric' => null,
            'explanation' => fake()->sentence(),
            'source_heading' => fake()->sentence(3),
            'source_quote' => fake()->sentence(),
        ];
    }

    public function mcq(): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::Mcq->value,
            'options' => [
                ['key' => 'A', 'text' => fake()->sentence()],
                ['key' => 'B', 'text' => fake()->sentence()],
                ['key' => 'C', 'text' => fake()->sentence()],
                ['key' => 'D', 'text' => fake()->sentence()],
            ],
            'correct_key' => 'A',
            'reference_answer' => null,
            'rubric' => null,
        ]);
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'type' => QuestionType::Open->value,
            'options' => null,
            'correct_key' => null,
            'reference_answer' => fake()->paragraph(),
            'rubric' => ['Key idea 1', 'Key idea 2'],
        ]);
    }

    public function difficulty(Difficulty|string $difficulty): static
    {
        return $this->state(fn () => [
            'difficulty' => $difficulty instanceof Difficulty ? $difficulty->value : $difficulty,
        ]);
    }
}
