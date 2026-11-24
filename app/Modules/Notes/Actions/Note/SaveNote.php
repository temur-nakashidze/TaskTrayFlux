<?php

namespace App\Modules\Notes\Actions\Note;

use App\Models\User;
use App\Modules\Notes\Models\Note;
use App\Modules\Shared\Tagging\Actions\SyncTags;
use Illuminate\Support\Facades\DB;

final class SaveNote
{
    public function __construct(private SyncTags $syncTags) {}

    /** @param  array<int, int|string>  $tagIds */
    public function handle(
        User $user,
        ?int $noteId,
        string $title,
        ?string $body,
        ?int $folderId,
        array $tagIds = [],
    ): Note {
        return DB::transaction(function () use ($user, $noteId, $title, $body, $folderId, $tagIds): Note {
            if ($folderId !== null) {
                $user->noteFolders()->findOrFail($folderId);
            }

            $note = $noteId === null
                ? $user->notes()->make()
                : $user->notes()->findOrFail($noteId);

            $note->fill([
                'title' => $title,
                'body' => $body ?? '',
                'folder_id' => $folderId,
            ]);
            $note->save();
            $this->syncTags->handle($note, $user, $tagIds);

            return $note;
        });
    }
}
