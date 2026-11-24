<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Models\User;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Support\Facades\DB;

final class RestoreNoteFolders
{
    public function __construct(private RestoreNoteFolder $restoreNoteFolder) {}

    /** @param  array<int, int|string>  $folderIds */
    public function handle(User $user, array $folderIds): void
    {
        $folders = $user->noteFolders()->trashedRoots()->whereKey($folderIds)->get();

        DB::transaction(function () use ($folders): void {
            $folders->each(fn (NoteFolder $folder) => $this->restoreNoteFolder->handle($folder));
        });
    }
}
