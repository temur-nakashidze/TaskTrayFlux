<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Models\User;
use App\Modules\Notes\Models\NoteFolder;

final class UpdateNoteFolder
{
    public function handle(User $user, int $folderId, string $name): NoteFolder
    {
        $folder = $user->noteFolders()->findOrFail($folderId);
        $folder->update(['name' => $name]);

        return $folder;
    }
}
