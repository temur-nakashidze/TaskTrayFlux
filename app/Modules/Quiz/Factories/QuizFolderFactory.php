<?php

namespace App\Modules\Quiz\Factories;

use App\Modules\Quiz\Models\QuizFolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizFolder>
 */
class QuizFolderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Factory::factoryForModel((string) config('auth.providers.users.model')),
            'parent_folder_id' => null,
            'name' => fake()->words(2, true),
            'position' => 0,
        ];
    }
}
