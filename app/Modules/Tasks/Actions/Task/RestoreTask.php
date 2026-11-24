<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Modules\Tasks\Models\Task;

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
