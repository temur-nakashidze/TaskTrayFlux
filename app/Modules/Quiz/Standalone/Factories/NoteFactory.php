<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Standalone\Factories;

use App\Modules\Quiz\Standalone\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    protected $model = Note::class;

    public function definition(): array
    {
        return [
            'user_id' => Factory::factoryForModel((string) config('auth.providers.users.model')),
            'title' => fake()->sentence(4),
            'content' => fake()->paragraphs(3, true),
        ];
    }

    public function withTitle(string $title): static
    {
        return $this->state(fn () => [
            'title' => $title,
        ]);
    }

    public function withContent(string $content): static
    {
        return $this->state(fn () => [
            'content' => $content,
        ]);
    }
}
