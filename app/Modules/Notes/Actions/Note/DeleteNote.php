<?php

namespace App\Modules\Notes\Actions\Note;

use App\Modules\Notes\Models\Note;

final class DeleteNote
{
    public function handle(Note $note): void
    {
        $note->delete();
    }
}
