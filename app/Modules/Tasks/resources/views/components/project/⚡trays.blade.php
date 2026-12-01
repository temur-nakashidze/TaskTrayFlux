<?php

use App\Modules\Shared\Tagging\Actions\GetTagOptions;
use App\Modules\Tasks\Actions\Task\CreateTask;
use App\Modules\Tasks\Actions\Workbench\RemoveTaskFromWorkbench;
use App\Modules\Tasks\Contracts\HasTrays;
use App\Modules\Tasks\Livewire\Concerns\ManagesTrays;
use App\Modules\Tasks\Livewire\Concerns\Tasks\ManagesTasks;
use App\Modules\Tasks\Livewire\Concerns\Tasks\MovesTasksToTray;
use App\Modules\Tasks\Livewire\Concerns\WithWorkbenchPulling;
use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

new class extends Component
{
    use ManagesTasks;
    use ManagesTrays;
    use MovesTasksToTray;
    use WithWorkbenchPulling;

    #[Locked]
    public Model $owner;

    public ?int $selectedTask = null;

    public ?string $taskNote = null;

    public function mount(Model&HasTrays $owner): void
    {
        $this->owner = $owner;
    }

    protected function taskScope(): Builder
    {
        return $this->owner->tasks()->getQuery()->select('tasks.*');
    }

    #[Computed]
    public function project(): Project
    {
        return $this->owner->owningProject();
    }

    #[Computed]
    public function moveRoutes(): array
    {
        return auth()->user()->projects()
            ->where('id', '!=', $this->project->getKey())
            ->ordered('asc')
            ->with([
                'trays' => fn ($query) => $query->ordered('asc'),
                'shelves' => fn ($query) => $query->ordered('asc')->with([
                    'trays' => fn ($query) => $query->ordered('asc'),
                ]),
            ])
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'trays' => $project->trays->map->only('id', 'name')->values(),
                'shelves' => $project->show_shelves
                    ? $project->shelves->map(fn ($shelf) => [
                        'id' => $shelf->id,
                        'name' => $shelf->name,
                        'trays' => $shelf->trays->map->only('id', 'name')->values(),
                    ])->values()
                    : [],
            ])
            ->filter(fn (array $project) => $project['trays']->isNotEmpty()
                || collect($project['shelves'])->contains(fn (array $shelf) => $shelf['trays']->isNotEmpty()))
            ->values()
            ->all();
    }

    protected function pullableTasks(): Builder
    {
        return $this->project->tasks()->notOnWorkbench()->getQuery();
    }

    protected function trayOwner(): Model&HasTrays
    {
        return $this->owner;
    }

    #[Computed]
    public function trays()
    {
        return $this->owner
            ->trays()
            ->ordered('asc')
            ->with([
                'completedTasks' => fn ($q) => $q->ordered()->with('cuts', 'tags'),
                'activeTasks' => fn ($q) => $q->ordered()->with('cuts', 'tags', 'workbenchReference'),
            ])
            ->withCount('activeTasks')
            ->withCount('completedTasks')
            ->get();
    }

    public function addTask(CreateTask $action, int $trayId, string $title, array $tags = []): void
    {
        $tray = $this->trayOwner()->trays()->findOrFail($trayId);

        $action->handle(auth()->user(), $title, tray: $tray, project: $this->project, tags: $tags);
        $this->dispatch('tags-updated');
    }

    #[\Livewire\Attributes\On('tags-updated')]
    public function refreshTags(): void
    {
        unset($this->tagOptions, $this->trays);
    }

    public function openTrash(): void
    {
        $this->dispatch('open-trays-trash', ownerType: $this->owner::class, ownerId: $this->owner->getKey());
    }

    #[Computed]
    public function hasTrashedTrays(): bool
    {
        return $this->owner->trays()->onlyTrashed()->exists();
    }

    #[\Livewire\Attributes\On('trays-restored')]
    public function refreshTrays(): void
    {
        unset($this->trays);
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
        $note = $this->taskNote;
        $task->update(['note' => $note]);
        $this->modal('update-note')->close();
    }

    #[Computed]
    public function tagOptions(): array
    {
        return app(GetTagOptions::class)->handle(auth()->user(), 'task');
    }

    private function removeTaskFromWorkbench(RemoveTaskFromWorkbench $action, int $taskId): void
    {
        $task = $this->taskScope()->findOrFail($taskId);
        $action->handle($task);
        $this->dispatch('workbench-updated');
    }

    #[Renderless]
    public function toggleWorkbenchTask(RemoveTaskFromWorkbench $action, int $taskId): void
    {
        $task = $this->project->tasks()->findOrFail($taskId);

        $task->workbenchReference
            ? $this->removeTaskFromWorkbench($action, $taskId)
            : $this->pullToWorkbench($task->id, $this->project->workbench->id);
    }
};
?>

<div x-data="taskMoveMenu(@js($this->moveRoutes))" x-on:task-move-open="openProjects($event.detail.taskId, $event.detail.trigger)"
    x-on:task-move-close="scheduleClose()">
    @if ($this->trays->isNotEmpty())
        <div class="mb-4 flex items-start gap-2">
            <flux:heading class="font-display font-medium!" variant="muted" size="xl">Trays</flux:heading>
            <flux:spacer />
            <flux:button wire:click="openTrash" icon="archive-ph-duotone" variant="filled-bordered" size="sm"
                aria-label="Open trashed trays" title="Open trash" />
            <flux:button wire:click="addTray" icon="plus" size="sm" variant="filled-bordered">Add Tray
            </flux:button>
        </div>
    @endif

    <x-ui.pan-board name="trays" wire:sort="moveTray" wire:sort:config="{ forceFallback: true }" wire:transition
        wire:sort:group="trays" class="min-h-[calc(100vh-16rem)] w-full pb-6" :class="$this->trays->isEmpty() ? 'items-center justify-center' : ''" scroll-on="tray-added">
        @if ($this->trays->isEmpty())
            <x-ui.empty-state icon="archive-box" heading="No trays yet"
                description="Add a tray to start organizing tasks in this project." class="h-full w-full">
                <x-slot:action>
                    <div class="flex items-center gap-2">
                        <flux:button wire:click="addTray" icon="plus" size="sm" variant="filled">Add first tray
                        </flux:button>
                        @if ($this->hasTrashedTrays)
                            <flux:button wire:click="openTrash" icon="archive-box" variant="filled" size="sm">
                                Open trash
                            </flux:button>
                        @endif
                    </div>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            @foreach ($this->trays as $tray)
                <x-tasks::project.tray :tray="$tray" wire:key="trays-tray-{{ $tray->id }}"
                    x-sort:item="{{ $tray->id }}" badgeColor="{{ $this->project->color }}">
                    <div wire:sort="moveTask" wire:sort:config="{ forceFallback: true }" wire:sort:group="tray"
                        wire:sort:group-id="{{ $tray->id }}"
                        class="-mx-1 min-h-0 flex-1 space-y-2 overflow-x-hidden overflow-y-auto px-1">
                        @if ($tray->active_tasks_count === 0 && $tray->completed_tasks_count === 0)
                            <x-ui.empty-state wire:sort:ignore icon="inbox" heading="No tasks in this tray"
                                description="Add a task to get started." class="min-h-0 flex-1" />
                        @else
                            @foreach ($tray->activeTasks as $activeTask)
                                <x-tasks::project.task :task="$activeTask" toggleColor="{{ $owner->color }}" move
                                    wire:key="active-task-{{ $activeTask->id }}" :tags="$activeTask->tags"
                                    wire:sort:item="{{ $activeTask->id }}">
                                    <x-slot:actions>
                                        <flux:button.group>
                                            <flux:button variant="filled"
                                                wire:click="completeTask({{ $activeTask->id }})" icon="check"
                                                size="sm" />
                                            @if ($this->project->show_workbench)
                                                <flux:toggle size="sm" class="rounded-l-none" variant="filled"
                                                    icon="pencil-ruler-ph" color="{{ $this->project->color }}"
                                                    x-on:change="$wire.toggleWorkbenchTask({{ $activeTask->id }})"
                                                    :checked="$activeTask->workbenchReference" />
                                            @endif
                                        </flux:button.group>
                                    </x-slot:actions>
                                    </x-project.task>
                            @endforeach
                        @endif
                    </div>
                    <x-slot:completed>
                        @foreach ($tray->completedTasks as $completedTask)
                            <x-tasks::project.task :task="$completedTask" completed move wire:transition
                                wire:key="completed-task-{{ $completedTask->id }}" :tags="$completedTask->tags"
                                wire:sort:item="{{ $completedTask->id }}" class="" :completed="true"
                                :context="true">
                                <x-slot:actions>
                                    <flux:button variant="filled" icon="arrow-uturn-up"
                                        x-on:click="$wire.restoreTask({{ $completedTask->id }})" iconVariant="outline"
                                        size="sm" />
                                </x-slot:actions>
                                </x-project.task>
                        @endforeach
                    </x-slot:completed>
                    </x-project.tray>
            @endforeach
        @endif
    </x-ui.pan-board>
    <flux:modal name="update-note" class="min-w-100">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Add Note</flux:heading>
            </div>

            <flux:textarea spellcheck="false" rows="8" autofocus label="Task note" wire:model="taskNote">
            </flux:textarea>
            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary" wire:click="updateNote">Save </flux:button>
            </div>
        </div>
    </flux:modal>
    <x-tasks::ui.task-move-menu />
</div>
