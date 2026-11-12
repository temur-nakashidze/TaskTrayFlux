<?php

namespace App\Modules\Notes\Database\Factories;

use App\Models\User;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NoteFolder> */
#[UseModel(NoteFolder::class)]
class NoteFolderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'parent_folder_id' => null,
            'name' => ucfirst(fake()->sentence(2)),
        ];
    }

    public function under(NoteFolder $folder): static
    {
        return $this->state(fn () => [
            'user_id' => $folder->user_id,
            'parent_folder_id' => $folder->id,
        ]);
    }
}
