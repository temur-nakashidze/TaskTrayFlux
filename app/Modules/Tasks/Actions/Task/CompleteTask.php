<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Models\User;
use App\Modules\Tasks\Actions\TimeTracking\PauseTaskTimer;
use App\Modules\Tasks\Actions\Workbench\FoldTimeEntriesIntoDuration;
use App\Modules\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;

final class CompleteTask
{
    public function __construct(
        private FoldTimeEntriesIntoDuration $fold,
        private PauseTaskTimer $pauseTaskTimer,
    ) {}

    public function handle(Task $task, User $user): Task
    {

        return DB::transaction(function () use ($task, $user) {

            if ($task->runningTimeEntry) {
                $this->pauseTaskTimer->handle($user);
                $task->refresh();
            }
            $this->fold->handle($task);

            $task->workbenchTask?->delete();

            $now = now();

            $task->cuts()->whereNull('completed_at')
                ->update(['completed_at' => $now]);

            $task->update([
                'completed_at' => $now,
            ]);

            return $task;
        });

    }
}
