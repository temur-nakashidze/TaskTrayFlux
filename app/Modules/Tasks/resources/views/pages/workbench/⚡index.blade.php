<?php

use App\Models\User;
use App\Modules\Tasks\Actions\Task\RestoreTask;
use App\Modules\Tasks\Actions\TimeTracking\PauseTaskTimer;
use App\Modules\Tasks\Actions\TimeTracking\ResumeTaskTimer;
use App\Modules\Tasks\Actions\TimeTracking\StartTaskTimer;
use App\Modules\Tasks\Actions\Workbench\ClearCompletedTasks;
use App\Modules\Tasks\Actions\Workbench\CompleteWorkbenchTask;
use App\Modules\Tasks\Actions\Workbench\RemoveTaskFromActive;
use App\Modules\Tasks\Actions\Workbench\RemoveTaskFromWorkbench;
use App\Modules\Tasks\Livewire\Concerns\Tasks\ManagesTasks;
use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Workbench;
use App\Modules\Tasks\Models\WorkbenchTask;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    use ManagesTasks;

    public Workbench $workbench;

    public Project $project;

    public User $user;

    public function mount(Project $project)
    {
        $this->project = auth()->user()->projects()->findOrFail($project->getKey());
        $this->workbench = $this->project->workbench()->firstOrFail();
        $this->user = auth()->user();
    }

    #[Computed]
    public function workbenchTasks()
    {
        return $this->workbench
            ->workbenchTasks()
            ->with(['task', 'task.cuts', 'task.tags', 'task.timeEntries', 'task.runningTimeEntry'])
            ->ordered()
            ->get();
    }

    public function taskScope(): Builder
    {
        return Task::onWorkbench($this->workbench);
    }

    public function moveWorkbenchTask(int $id, int $position): void
    {
        $workbenchTask = $this->findWorkbenchTask($id);
        $workbenchTask->moveToPosition($position);

        unset($this->workbenchTasks);
    }

    #[Computed]
    public function unplayedTasks()
    {
        return $this->workbenchTasks->filter(fn (WorkbenchTask $wt) => $wt->task->timeEntries->isEmpty());
    }

    #[Computed]
    public function playedTasks()
    {
        return $this->workbenchTasks->filter(fn (WorkbenchTask $wt) => $wt->task->timeEntries->isNotEmpty() && $wt->task->completed_at === null);
    }

    #[Computed]
    public function completedTasks()
    {
        return $this->workbenchTasks->filter(fn (WorkbenchTask $wt) => $wt->task->completed_at !== null);
    }

    #[Computed]
    public function runningTask(): ?Task
    {
        return $this->workbenchTasks->first(fn (WorkbenchTask $wt) => $wt->task->runningTimeEntry)?->task;
    }

    public function toggleTimer(
        PauseTaskTimer $pauseTaskTimer,
        StartTaskTimer $startTaskTimer,
        WorkbenchTask $workbenchTask,
    ): void {
        $workbenchTask = $this->findWorkbenchTask($workbenchTask);
        $task = $workbenchTask->task;

        if ($task->runningTimeEntry) {
            $pauseTaskTimer->handle($this->user);
        } else {
            $startTaskTimer->handle($task, $this->user);
        }

        unset($this->workbenchTasks);
        $this->dispatch('timer-changed');
    }

    public function toggleGlobalTimer(PauseTaskTimer $pauseTaskTimer, ResumeTaskTimer $resumeTaskTimer): void
    {
        $runningEntry = $this->user->timeEntries()->whereNull('ended_at')->first();

        if ($runningEntry) {
            $pauseTaskTimer->handle($this->user);

            unset($this->workbenchTasks);
            $this->dispatch('timer-changed');

            return;
        }

        $entry = $resumeTaskTimer->handle($this->user);

        if (! $entry) {
            return;
        }

        unset($this->workbenchTasks);
        $this->dispatch('timer-changed');
    }

    #[On('close-workbench')]
    public function closeWorkbench(PauseTaskTimer $pauseTaskTimer)
    {
        if ($this->user->timeEntries()->whereNull('ended_at')->exists()) {
            $pauseTaskTimer->handle($this->user);
        }

        $this->dispatch('timer-changed');

        return $this->redirectRoute('project', $this->workbench->project, navigate: true);
    }

    public function completeTask(CompleteWorkbenchTask $action, WorkbenchTask $workbenchTask)
    {
        $workbenchTask = $this->findWorkbenchTask($workbenchTask);
        $action->handle($workbenchTask->task, $this->user);
        $this->dispatch('timer-changed');
    }

    public function restoreTask(RestoreTask $action, WorkbenchTask $workbenchTask)
    {
        $workbenchTask = $this->findWorkbenchTask($workbenchTask);
        $action->handle($workbenchTask->task);
    }

    public function clearCompleted(ClearCompletedTasks $action): void
    {
        $action->handle($this->workbench);

        unset($this->workbenchTasks);
        $this->dispatch('timer-changed');
    }

    public function removeFromActive(RemoveTaskFromActive $action, WorkbenchTask $workbenchTask): void
    {
        $workbenchTask = $this->findWorkbenchTask($workbenchTask);
        $action->handle($workbenchTask->task);

        unset($this->workbenchTasks);
        $this->dispatch('timer-changed');
    }

    public function removeTask(RemoveTaskFromWorkbench $action, int $taskId)
    {
        $task = $this->workbench->workbenchTasks()->where('task_id', $taskId)->firstOrFail()->task;
        $action->handle($task);
        $this->dispatch('workbench-updated');
        $this->dispatch('timer-changed');
    }

    private function findWorkbenchTask(int|WorkbenchTask $workbenchTask): WorkbenchTask
    {
        $id = $workbenchTask instanceof WorkbenchTask ? $workbenchTask->getKey() : $workbenchTask;

        return $this->workbench->workbenchTasks()->findOrFail($id);
    }

    #[On('project-updated')]
    public function refresh() {}
};
?>

<div>
    <livewire:tasks::components.project.project-header :project="$this->project" />
    <div class="grid h-[calc(100vh-12rem)] w-full grid-cols-2 gap-8 pb-4">
        <div class="flex h-full flex-col gap-8">
            @include('tasks::pages.workbench.started-tasks')

            @include('tasks::pages.workbench.completed-tasks')
        </div>
        @include('tasks::pages.workbench.todo-tasks')
    </div>
</div>
