<?php

namespace App\Modules\Task\Actions\Workbench;

use App\Models\User;
use App\Modules\Task\Actions\TimeTracking\PauseTaskTimer;
use App\Modules\Task\Models\Task;

final class CompleteWorkbenchTask
{
    public function handle(Task $task, User $user): Task
    {
        if ($task->runningTimeEntry) {
            app(PauseTaskTimer::class)->handle($user);

            $task->refresh();
        }

        $task->update([
            'completed_at' => now(),
        ]);

        return $task->refresh();
    }
}
