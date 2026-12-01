<?php

namespace App\Modules\Tasks\Livewire\Concerns\Tasks;

use App\Models\User;
use App\Modules\Tasks\Actions\Task\MoveTaskToTray;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Tray;

trait MovesTasksToTray
{
    public function moveTaskToTray(MoveTaskToTray $action, int $taskId, int $trayId): void
    {
        /** @var User $user */
        $user = auth()->user();
        $task = $this->taskScope()->findOrFail($taskId);
        $tray = Tray::query()->forUser($user)->findOrFail($trayId);
        $destinationProject = $tray->trayable->owningProject();

        abort_if((int) $task->project_id === (int) $destinationProject->getKey(), 422);

        $action->handle($user, $task, $tray);

        $this->dispatch('tasks-changed');
        $this->dispatch('tags-updated');
        $this->dispatch('workbench-updated');
    }
}
