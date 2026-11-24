<?php

namespace App\Modules\Notes\Actions\Note;

use App\Models\User;
use App\Modules\Notes\Actions\NoteFolder\RestoreNoteFolder;
use Illuminate\Support\Facades\DB;

final class RestoreNotes
{
    public function __construct(private RestoreNoteFolder $restoreNoteFolder) {}

    /** @param  array<int, int|string>  $noteIds */
    public function handle(User $user, array $noteIds): void
    {
        $notes = $user->notes()->onlyTrashed()->with('folder')->whereKey($noteIds)->get();

        DB::transaction(function () use ($notes): void {
            foreach ($notes as $note) {
                if ($note->folder?->trashed()) {
                    $this->restoreNoteFolder->handle($note->folder);

                    continue;
                }

                $note->restore();
            }
        });
    }
}
