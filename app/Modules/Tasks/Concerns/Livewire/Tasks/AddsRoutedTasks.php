<?php

namespace App\Modules\Tasks\Concerns\Livewire\Tasks;

use App\Modules\Tasks\Actions\Task\CreateTask;
use Livewire\Attributes\On;

trait AddsRoutedTasks
{
    #[On('add-routed-task')]
    public function addRoutedTask(
        CreateTask $action,
        string $title,
        ?int $projectId = null,
        ?int $shelfId = null,
        ?int $trayId = null,
        array $tags = [],
    ): void {
        $user = auth()->user();

        abort_if($shelfId && ! $projectId, 422);

        $project = $projectId ? $user->projects()->findOrFail($projectId) : null;

        // the owner is the shelf when one was chosen, otherwise the project
        $owner = $shelfId ? $project->shelves()->findOrFail($shelfId) : $project;

        $tray = match (true) {
            $owner === null => null,
            $trayId !== null => $owner->trays()->findOrFail($trayId),
            default => $owner->trays()->ordered('asc')->first(),
        };

        abort_if($owner !== null && $tray === null, 422);

        $action->handle($user, $title, tray: $tray, project: $project, tags: $tags);

        $this->dispatch('tasks-changed');
        $this->dispatch('tags-updated');
    }
}
