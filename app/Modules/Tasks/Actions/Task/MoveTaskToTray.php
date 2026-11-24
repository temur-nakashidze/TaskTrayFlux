<?php

namespace App\Modules\Tasks\Actions\Task;

use App\Models\User;
use App\Modules\Tasks\Actions\Workbench\RemoveTaskFromWorkbench;
use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Tray;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class MoveTaskToTray
{
    public function __construct(private RemoveTaskFromWorkbench $removeTaskFromWorkbench) {}

    public function handle(User $user, Task $task, Tray $tray, int $position = 0): void
    {
        if ($task->trashed() || (int) $task->user_id !== (int) $user->getKey()) {
            throw new AuthorizationException('You may not move this task.');
        }

        $trayOwner = $tray->trayable;

        if (! $trayOwner instanceof HasTrays) {
            throw new InvalidArgumentException('The destination tray must belong to a project or shelf.');
        }

        $project = $trayOwner->owningProject();

        if (
            $tray->trashed()
            || (method_exists($trayOwner, 'trashed') && $trayOwner->trashed())
            || $project->trashed()
            || (int) $project->user_id !== (int) $user->getKey()
        ) {
            throw new AuthorizationException('You may not move a task to this tray.');
        }

        DB::transaction(function () use ($task, $tray, $project): void {
            if ((int) $task->project_id !== (int) $project->getKey()) {
                $this->removeTaskFromWorkbench->handle($task);
                $task->update(['project_id' => $project->getKey()]);
            }

            $task->moveToTray($tray, $position);
        });
    }
}
