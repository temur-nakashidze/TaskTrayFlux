<?php

namespace App\Modules\Notes\Database\Factories;

use App\Models\User;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Note> */
#[UseModel(Note::class)]
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'folder_id' => null,
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
        ];
    }

    public function inFolder(NoteFolder $folder): static
    {
        return $this->state(fn () => [
            'user_id' => $folder->user_id,
            'folder_id' => $folder->id,
        ]);
    }
}
