<?php

namespace App\Modules\Tasks\Livewire\Concerns\Tasks;

use App\Modules\Tasks\Actions\Task\CompleteTask;
use App\Modules\Tasks\Actions\Task\DeleteTask;
use App\Modules\Tasks\Actions\Task\RestoreTask;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Renderless;

trait ManagesTasks
{
    use ManagesCuts;

    /** The tasks this component is allowed to touch. */
    abstract protected function taskScope(): Builder;

    public function completeTask(CompleteTask $action, int $taskId): void
    {
        $task = $this->taskScope()->findOrFail($taskId);
        $action->handle($task, auth()->user());
        $this->afterTaskChange();
    }

    public function deleteTask(DeleteTask $action, int $taskId): void
    {
        $action->handle($this->taskScope()->findOrFail($taskId));
        $this->afterTaskChange();
    }

    public function restoreTask(RestoreTask $action, int $taskId): void
    {
        $action->handle($this->taskScope()->withTrashed()->findOrFail($taskId));
        $this->afterTaskChange();
    }

    #[Renderless]
    public function renameTask(int $taskId, string $title): void
    {
        $title = mb_substr(trim($title), 0, 255);

        if ($title !== '') {
            $this->taskScope()->findOrFail($taskId)->update(['title' => $title]);
        }
    }

    protected function afterTaskChange(): void
    {
        $this->dispatch('tasks-changed');
    }
}
