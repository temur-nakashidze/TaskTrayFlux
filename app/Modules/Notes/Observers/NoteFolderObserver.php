<?php

namespace App\Modules\Notes\Observers;

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;

class NoteFolderObserver
{
    public function creating(NoteFolder $folder): void
    {
        if ($folder->position !== null) {
            return;
        }

        $query = NoteFolder::query()->where('user_id', $folder->user_id);

        $folder->parent_folder_id === null
            ? $query->whereNull('parent_folder_id')
            : $query->where('parent_folder_id', $folder->parent_folder_id);

        $folder->position = (int) ($query->max('position') ?? -1) + 1;
    }

    public function deleting(NoteFolder $folder): void
    {
        if ($folder->isForceDeleting()) {
            return;
        }

        $folder->notes()->get()->each(fn (Note $note) => $note->delete());
        $folder->children()->get()->each(fn (NoteFolder $child) => $child->delete());
    }

    public function forceDeleting(NoteFolder $folder): void
    {
        $folder->notes()->withTrashed()->get()->each(fn (Note $note) => $note->forceDelete());
        $folder->children()->withTrashed()->get()->each(fn (NoteFolder $child) => $child->forceDelete());
    }

    public function restoring(NoteFolder $folder): void
    {
        $folder->children()->onlyTrashed()->get()->each(fn (NoteFolder $child) => $child->restore());
        $folder->notes()->onlyTrashed()->get()->each(fn (Note $note) => $note->restore());
    }
}
