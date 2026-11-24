<?php

namespace App\Modules\Notes\Actions\NoteFolder;

use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Support\Facades\DB;

final class DeleteNoteFolder
{
    public function handle(NoteFolder $folder): void
    {
        DB::transaction(fn () => $folder->delete());
    }
}
