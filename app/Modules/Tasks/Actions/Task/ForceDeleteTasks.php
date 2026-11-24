<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Modules\Tasks\Models\Tray;

class ForceDeleteTasks
{
    public function handle(Tray $tray, array $ids): int
    {
        $tasks = $tray->tasks()->onlyTrashed()->whereKey($ids)->get();

        $tasks->each(fn ($task) => $task->forceDelete());

        return $tasks->count();
    }
}
