<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Enums\QuizStatus;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    protected $model = Quiz::class;

    public function definition(): array
    {
        $sourceContent = fake()->paragraphs(3, true);
        $configuredModel = config('quiz.default_model') ?? array_key_first((array) config('quiz.models', []));

        return [
            'user_id' => Factory::factoryForModel((string) config('auth.providers.users.model')),
            'folder_id' => null,
            'title' => fake()->sentence(4),
            'status' => QuizStatus::Pending->value,
            'error_message' => null,
            'source_type' => null,
            'source_id' => null,
            'source_title' => fake()->sentence(3),
            'source_content' => $sourceContent,
            'source_hash' => hash('sha256', $sourceContent),
            'settings' => config('quiz.defaults', []),
            'model' => is_string($configuredModel) ? $configuredModel : 'default-model',
        ];
    }

    public function ready(): static
    {
        return $this->state(fn () => [
            'status' => QuizStatus::Ready->value,
            'error_message' => null,
        ]);
    }

    public function generating(): static
    {
        return $this->state(fn () => [
            'status' => QuizStatus::Generating->value,
        ]);
    }

    public function failed(string $message = 'Something went wrong'): static
    {
        return $this->state(fn () => [
            'status' => QuizStatus::Failed->value,
            'error_message' => $message,
        ]);
    }

    public function withSettings(array $settings): static
    {
        return $this->state(fn () => [
            'settings' => $settings,
        ]);
    }

    public function fromSource(int|string $sourceId, string $sourceType = 'note'): static
    {
        return $this->state(fn () => [
            'source_type' => $sourceType,
            'source_id' => $sourceId,
        ]);
    }
}
