<?php

namespace App\Modules\Notes\Observers;

use App\Modules\Notes\Models\Note;

class NoteObserver
{
    public function creating(Note $note): void
    {
        if ($note->position === null) {
            $note->position = 0;
        }
    }
}
