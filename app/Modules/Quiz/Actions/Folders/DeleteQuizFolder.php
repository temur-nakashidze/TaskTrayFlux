<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions\Folders;

use App\Modules\Quiz\Models\QuizFolder;
use Illuminate\Support\Facades\DB;

final class DeleteQuizFolder
{
    public function handle(QuizFolder $folder): void
    {
        DB::transaction(function () use ($folder): void {
            $parentFolderId = $folder->parent_folder_id;
            $parentSiblings = QuizFolder::query()->where('user_id', $folder->user_id);
            $parentFolderId === null
                ? $parentSiblings->whereNull('parent_folder_id')
                : $parentSiblings->where('parent_folder_id', $parentFolderId);

            $nextPosition = (int) ($parentSiblings->max('position') ?? -1) + 1;

            foreach ($folder->children()->ordered()->get() as $childFolder) {
                $childFolder->update([
                    'parent_folder_id' => $parentFolderId,
                    'position' => $nextPosition++,
                ]);
            }

            $folder->quizzes()->update(['folder_id' => $parentFolderId]);
            $folder->delete();
        });
    }
}
