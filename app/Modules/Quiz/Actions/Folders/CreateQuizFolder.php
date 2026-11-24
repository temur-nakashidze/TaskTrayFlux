<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions\Folders;

use App\Models\User;
use App\Modules\Quiz\Models\QuizFolder;

final class CreateQuizFolder
{
    public function handle(User $user, string $name, ?int $parentFolderId = null): QuizFolder
    {
        if ($parentFolderId !== null) {
            $user->quizFolders()->findOrFail($parentFolderId);
        }

        $siblings = QuizFolder::query()->where('user_id', $user->getKey());
        $parentFolderId === null
            ? $siblings->whereNull('parent_folder_id')
            : $siblings->where('parent_folder_id', $parentFolderId);

        return $user->quizFolders()->create([
            'parent_folder_id' => $parentFolderId,
            'name' => $name,
            'position' => (int) ($siblings->max('position') ?? -1) + 1,
        ]);
    }
}
