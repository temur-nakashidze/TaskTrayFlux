<?php

namespace App\Modules\Notes\Observers;

use App\Modules\Notes\Models\NoteFolder;

class NoteFolderObserver
{
    public function deleting(NoteFolder $folder): void
    {
        if ($folder->isForceDeleting()) {
            return;
        }

        $folder->notes()->get()->each(fn ($note) => $note->delete());
        $folder->children()->get()->each(fn (NoteFolder $child) => $child->delete());
    }

    public function restoring(NoteFolder $folder): void
    {
        $folder->children()->onlyTrashed()->get()->each(fn (NoteFolder $child) => $child->restore());
        $folder->notes()->onlyTrashed()->get()->each(fn ($note) => $note->restore());
    }
}
