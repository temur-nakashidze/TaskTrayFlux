<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions\Folders;

use App\Models\User;
use App\Modules\Quiz\Models\QuizFolder;

final class UpdateQuizFolder
{
    public function handle(User $user, int $folderId, string $name): QuizFolder
    {
        $folder = $user->quizFolders()->findOrFail($folderId);
        $folder->update(['name' => $name]);

        return $folder;
    }
}
