<?php

namespace App\Modules\Tasks\Actions\TimeTracking;

use App\Models\User;
use App\Modules\Tasks\Models\TimeEntry;

class PauseTaskTimer
{
    public function handle(User $user): void
    {
        TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->update([
                'ended_at' => now(),
            ]);
    }
}
