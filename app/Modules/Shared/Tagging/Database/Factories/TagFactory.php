<?php

namespace App\Modules\Shared\Tagging\Database\Factories;

use App\Models\User;
use App\Modules\Shared\Tagging\Enums\TagColor;
use App\Modules\Shared\Tagging\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tag> */
#[UseModel(Tag::class)]
final class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'module' => 'task',
            'name' => fake()->unique()->word(),
            'color' => TagColor::random()->value,
        ];
    }
}
