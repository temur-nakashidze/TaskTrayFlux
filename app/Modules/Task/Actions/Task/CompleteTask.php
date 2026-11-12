<?php

namespace App\Modules\Task\Actions\Task;

use App\Models\User;
use App\Modules\Task\Actions\TimeTracking\PauseTaskTimer;
use App\Modules\Task\Actions\Workbench\FoldTimeEntriesIntoDuration;
use App\Modules\Task\Models\Task;
use Illuminate\Support\Facades\DB;

final class CompleteTask
{
    public function __construct(private FoldTimeEntriesIntoDuration $fold) {}

    public function handle(Task $task, User $user): Task
    {

        return DB::transaction(function () use ($task, $user) {

            if ($task->runningTimeEntry) {
                app(PauseTaskTimer::class)->handle($user);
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
