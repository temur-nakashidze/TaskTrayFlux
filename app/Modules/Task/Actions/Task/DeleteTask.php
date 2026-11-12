<?php

namespace App\Modules\Task\Actions\Task;

use App\Modules\Task\Models\Task;

class DeleteTask
{
    public function handle(Task $task)
    {
        $task->delete();
    }
}
