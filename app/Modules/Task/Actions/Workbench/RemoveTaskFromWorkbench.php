<?php

namespace App\Modules\Task\Actions\Workbench;

use App\Modules\Task\Models\WorkbenchTask;

class RemoveTaskFromWorkbench
{
    /**
     * Create a new class instance.
     */
    public function handle(int $taskId)
    {
        WorkbenchTask::query()->where('task_id', $taskId)->delete();
    }
}
