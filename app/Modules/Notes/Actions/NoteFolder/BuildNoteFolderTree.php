<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Support\Collection;

final class BuildNoteFolderTree
{
    /**
     * @param  Collection<int, NoteFolder>  $folders
     * @return list<array{folder: NoteFolder, children: array}>
     */
    public function handle(Collection $folders): array
    {
        return $this->buildChildren($folders);
    }

    /** @param Collection<int, NoteFolder> $folders */
    private function buildChildren(Collection $folders, ?int $parentId = null): array
    {
        return $folders
            ->where('parent_folder_id', $parentId)
            ->values()
            ->map(fn (NoteFolder $folder): array => [
                'folder' => $folder,
                'children' => $this->buildChildren($folders, $folder->id),
            ])
            ->all();
    }
}
