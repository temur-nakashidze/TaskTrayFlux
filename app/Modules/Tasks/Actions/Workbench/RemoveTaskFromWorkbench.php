<?php

namespace App\Modules\Tasks\Actions\Workbench;

use App\Modules\Tasks\Models\Task;

final class RemoveTaskFromWorkbench
{
    public function handle(Task $task): void
    {
        $task->workbenchReference()->delete();
    }
}
