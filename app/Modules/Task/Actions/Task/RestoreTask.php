<?php

namespace App\Modules\Task\Actions\Task;

use App\Modules\Task\Models\Task;

final class RestoreTask
{
    public function handle(Task $task): Task
    {
        $task->update([
            'completed_at' => null,
        ]);

        return $task->refresh();
    }
}
