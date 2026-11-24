<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Modules\Tasks\Models\Task;

class DeleteTask
{
    public function handle(Task $task)
    {
        $task->delete();
    }
}
