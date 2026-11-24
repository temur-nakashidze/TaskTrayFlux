<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions\Folders;

use App\Modules\Quiz\Models\QuizFolder;
use Illuminate\Support\Collection;

final class BuildQuizFolderTree
{
    /**
     * @param  Collection<int, QuizFolder>  $folders
     * @return list<array{folder: QuizFolder, children: array}>
     */
    public function handle(Collection $folders): array
    {
        return $this->buildChildren($folders);
    }

    /**
     * @param  Collection<int, QuizFolder>  $folders
     * @return list<array{folder: QuizFolder, children: array}>
     */
    private function buildChildren(Collection $folders, ?int $parentId = null): array
    {
        return $folders
            ->where('parent_folder_id', $parentId)
            ->values()
            ->map(fn (QuizFolder $folder): array => [
                'folder' => $folder,
                'children' => $this->buildChildren($folders, (int) $folder->getKey()),
            ])
            ->all();
    }
}
