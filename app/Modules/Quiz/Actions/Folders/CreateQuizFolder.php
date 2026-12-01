<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions\Folders;

use App\Models\User;
use App\Modules\Quiz\Models\QuizFolder;

final class CreateQuizFolder
{
    public function handle(User $user, string $name, string $color): QuizFolder
    {
        return $user->quizFolders()->create([
            'parent_folder_id' => null,
            'name' => $name,
            'color' => $color,
            'position' => (int) ($user->quizFolders()->max('position') ?? -1) + 1,
        ]);
    }
}
