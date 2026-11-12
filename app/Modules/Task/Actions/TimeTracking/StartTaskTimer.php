<?php

namespace App\Modules\Task\Actions\TimeTracking;

use App\Models\User;
use App\Modules\Task\Models\Task;
use App\Modules\Task\Models\TimeEntry;
use Illuminate\Support\Facades\DB;

class StartTaskTimer
{
    public function handle(Task $task, User $user): TimeEntry
    {
        return DB::transaction(function () use ($task, $user) {
            TimeEntry::query()
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->update([
                    'ended_at' => now(),
                ]);

            return TimeEntry::create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'started_at' => now(),
            ]);
        });
    }
}
