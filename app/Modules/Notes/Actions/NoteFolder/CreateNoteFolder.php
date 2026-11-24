<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Models\User;
use App\Modules\Notes\Models\NoteFolder;

final class CreateNoteFolder
{
    public function handle(User $user, string $name, ?int $parentFolderId = null): NoteFolder
    {
        if ($parentFolderId !== null) {
            $user->noteFolders()->findOrFail($parentFolderId);
        }

        return $user->noteFolders()->create([
            'parent_folder_id' => $parentFolderId,
            'name' => $name,
        ]);
    }
}
