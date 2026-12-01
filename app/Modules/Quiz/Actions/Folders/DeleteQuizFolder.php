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
            foreach ($folder->children()->ordered()->get() as $childFolder) {
                $childFolder->update([
                    'parent_folder_id' => null,
                ]);
            }

            $folder->quizzes()->update(['folder_id' => null]);
            $folder->delete();
        });
    }
}
