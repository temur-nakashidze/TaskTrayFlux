<?php

namespace App\Modules\Notes\Actions\Note;

use App\Models\User;
use App\Modules\Notes\Models\Note;
use Illuminate\Support\Facades\DB;

final class ForceDeleteNotes
{
    /** @param  array<int, int|string>  $noteIds */
    public function handle(User $user, array $noteIds): void
    {
        $notes = $user->notes()->onlyTrashed()->whereKey($noteIds)->get();

        DB::transaction(function () use ($notes): void {
            $notes->each(fn (Note $note) => $note->forceDelete());
        });
    }
}
