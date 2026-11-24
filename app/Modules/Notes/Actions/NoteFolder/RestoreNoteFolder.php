<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Modules\Notes\Models\NoteFolder;

final class RestoreNoteFolder
{
    public function handle(NoteFolder $folder): void
    {
        while ($folder->parentFolder?->trashed()) {
            $folder = $folder->parentFolder;
        }

        $folder->restore();
    }
}
