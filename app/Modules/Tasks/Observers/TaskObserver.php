<?php

namespace App\Modules\Tasks\Observers;

use App\Modules\Tasks\Models\Task;

class TaskObserver
{
    public function deleting(Task $task): void
    {
        $task->cuts()->get()->each(fn ($cut) => $cut->delete());
        $task->timeEntries()->delete();
        $task->workbenchReference()?->delete();
    }

    public function restoring(Task $task): void
    {
        $task->cuts()->onlyTrashed()->get()->each(fn ($cut) => $cut->restore());
    }

    public function forceDeleting(Task $task): void
    {
        $task->cuts()->withTrashed()->get()->each(fn ($cut) => $cut->forceDelete());
        $task->workbenchReference()->get()->each(fn ($reference) => $reference->forceDelete());
    }
}
