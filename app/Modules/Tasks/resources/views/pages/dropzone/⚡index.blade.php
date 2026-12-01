<?php

use App\Modules\Tasks\Concerns\Livewire\Tasks\AddsRoutedTasks;
use App\Modules\Shared\Enums\PaletteColor;
use App\Modules\Shared\Tagging\Actions\GetTagOptions;
use App\Modules\Tasks\Livewire\Concerns\Tasks\ManagesTasks;
use App\Modules\Tasks\Livewire\Concerns\Tasks\MovesTasksToTray;
use App\Modules\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    use AddsRoutedTasks;
    use ManagesTasks;
    use MovesTasksToTray;

    public ?int $selectedTask = null;

    public ?string $taskNote = null;

    protected function taskScope(): Builder
    {
        return Task::query()
            ->where('user_id', auth()->id())
            ->inDropzone();
    }

    #[Computed]
    public function routes(): array
    {
        return auth()->user()->projects()
            ->with([
                'trays' => fn ($q) => $q->ordered('asc'),
                'shelves' => fn ($q) => $q->ordered('asc')->with(['trays' => fn ($q) => $q->ordered('asc')]),
            ])
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'tintStyle' => ($p->color ?? PaletteColor::Cyan)->cssColor(500),
                'trays' => $p->trays->map->only('id', 'name')->values(),
                'shelves' => $p->show_shelves
                    ? $p->shelves->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'trays' => $s->trays->map->only('id', 'name')->values(),
                    ])->values()
                    : [],
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function tagOptions(): array
    {
        return app(GetTagOptions::class)->handle(auth()->user(), 'task');
    }

    #[Computed]
    public function dropzoneTaskCount(): int
    {
        return $this->taskScope()->count();
    }

    #[Computed]
    public function dropzoneTasks()
    {
        return $this->taskScope()
            ->with(['cuts', 'tags'])
            ->ordered()
            ->get();
    }

    public function redactingNote(Task $task): void
    {
        $task = $this->taskScope()->findOrFail($task->getKey());
        $this->selectedTask = $task->id;
        $this->taskNote = $task->note;
        $this->modal('update-note')->show();
    }

    public function updateNote(): void
    {
        $task = $this->taskScope()->findOrFail($this->selectedTask);
        $task->update(['note' => $this->taskNote]);
        $this->modal('update-note')->close();
        unset($this->dropzoneTasks);
    }

    #[On('tags-updated')]
    public function refreshTags(): void
    {
        unset($this->tagOptions);
        unset($this->dropzoneTasks);
    }

    #[On('tasks-changed')]
    public function refreshTasks(): void
    {
        unset($this->dropzoneTasks);
        unset($this->dropzoneTaskCount);
    }

    public function render()
    {
        return $this->view()->title('Drop Zone');
    }
};
?>

<div x-data="taskMoveMenu(@js($this->routes))"
    x-on:task-move-open="openProjects($event.detail.taskId, $event.detail.trigger)"
    x-on:task-move-close="scheduleClose()">
    <div class="grid grid-cols-2 gap-8">

        @include('tasks::pages.dropzone.drop-area')
    </div>
    <x-tasks::ui.task-move-menu />
</div>
