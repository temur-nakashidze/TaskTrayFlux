<?php

namespace App\Modules\Task\Actions\Task;

use App\Modules\Task\Models\Tray;

class ForceDeleteTasks
{
    public function handle(Tray $tray, array $ids)
    {

        return $tasks = $tray->tasks()->onlyTrashed()->whereKey($ids)->forceDelete();

    }
}
