<?php

namespace App\Modules\Tasks\Actions\TimeTracking;

use App\Models\User;
use App\Modules\Tasks\Models\TimeEntry;

class ResumeTaskTimer
{
    public function handle(User $user): ?TimeEntry
    {
        $lastEntry = $user->timeEntries()->whereNotNull('ended_at')->latest('started_at')->first();

        if (! $lastEntry) {
            return null;
        }

        return $user->timeEntries()->create([
            'task_id' => $lastEntry->task_id,
            'started_at' => now(),
        ]);
    }
}
