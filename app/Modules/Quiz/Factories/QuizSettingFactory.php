<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Models\QuizSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizSetting>
 */
class QuizSettingFactory extends Factory
{
    protected $model = QuizSetting::class;

    public function definition(): array
    {
        return [
            'user_id' => Factory::factoryForModel((string) config('auth.providers.users.model')),
            'defaults' => config('quiz.defaults', []),
        ];
    }

    public function withDefaults(array $defaults): static
    {
        return $this->state(fn () => [
            'defaults' => $defaults,
        ]);
    }
}
