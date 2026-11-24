<?php

namespace App\Modules\Tasks\Actions\Workbench;

use App\Models\User;
use App\Modules\Tasks\Actions\TimeTracking\PauseTaskTimer;
use App\Modules\Tasks\Models\Task;

final class CompleteWorkbenchTask
{
    public function __construct(private PauseTaskTimer $pauseTaskTimer) {}

    public function handle(Task $task, User $user): Task
    {
        if ($task->runningTimeEntry) {
            $this->pauseTaskTimer->handle($user);

            $task->refresh();
        }

        $task->update([
            'completed_at' => now(),
        ]);

        return $task->refresh();
    }
}
