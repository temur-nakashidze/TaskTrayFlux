<?php

use App\Modules\Tasks\Actions\Project\UpdateProject;
use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Shelf;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Project $project;

    public ?Shelf $shelf = null;

    public bool $onWorkbench = false;

    public string $projectName = '';

    public bool $showWorkbench = true;

    public bool $showShelves = true;

    public function mount()
    {
        $this->projectName = $this->project->name;
        $this->onWorkbench = request()->routeIs('workbench');
        $this->showWorkbench = $this->project->show_workbench;
        $this->showShelves = $this->project->show_shelves;
    }

    #[Computed]
    #[On(['workbench-updated', 'trays-updated'])]
    public function workbenchTasksCount(): int
    {
        return $this->project->workbench->workbenchTasks()->count();
    }

    #[Renderless]
    public function renameProject(UpdateProject $action, int $projectId, string $value): void
    {
        $project = auth()->user()->projects()->findOrFail($projectId);
        $name = mb_substr(trim($value), 0, 255);

        if ($name === '') {
            $this->projectName = $project->name; // revert

            return;
        }

        if ($name !== $project->name) {
            $action->handle($project, $name, $project->color?->value);
        }

        $this->projectName = $name;

        $this->dispatch('project-updated');
    }

    public function saveVisibilitySettings(): void
    {
        $validated = $this->validate([
            'showWorkbench' => ['required', 'boolean'],
            'showShelves' => ['required', 'boolean'],
        ]);

        $project = auth()->user()->projects()->findOrFail($this->project->getKey());
        $project->update([
            'show_workbench' => $validated['showWorkbench'],
            'show_shelves' => $validated['showShelves'],
        ]);

        $this->project = $project;

        $this->dispatch('project-visibility-updated');
        $this->dispatch('project-updated');
    }

    #[On('project-updated')]
    public function refresh(): void {}
};
?>
<div>
    <div class="sticky top-0 z-60 -mx-8 mb-8 flex items-center justify-between gap-2 border-b border-zinc-200/50 px-6 py-5 backdrop-blur-md dark:border-zinc-800/50 dark:bg-zinc-800/10">
        @if ($project->show_workbench)
            <x-tasks::project.workbench-button
                :project="$project"
                :count="$this->workbenchTasksCount"
                :active="$onWorkbench"
            />
        @endif
        @if ($shelf)
            <flux:button
                href="{{ route('project', $project) }}"
                wire:navigate
                icon="arrow-left"
                variant="subtle"
                aria-label="Back to project"
                title="Back to project"
            />
        @endif
        <x-ui.input-ghost
            wire:key="project-name-{{ $project->id }}"
            :value="$projectName"
            maxlength="255"
            x-on:save="$wire.renameProject({{ $project->id }}, $event.detail)"
            class="font-display text-2xl font-semibold! text-zinc-700 dark:text-zinc-50/70"
        />
        @if ($shelf)
            <flux:badge color="{{ $project->color }}">{{ $shelf->name ?: 'Untitled shelf' }}</flux:badge>
        @endif
        <flux:spacer />

        <div class="-mr-4 ml-2 flex items-center gap-1">
            <flux:modal.trigger name="project-blueprint">
                <flux:button icon="blueprint-ph" variant="subtle"></flux:button>
            </flux:modal.trigger>
            <flux:button
                icon="clock-counter-clockwise-ph-duotone"
                variant="subtle"
                wire:click="$dispatch('open-project-log')"
            />
            <flux:modal.trigger name="project-settings">
                <flux:button icon="sliders-ph-duotone" variant="subtle"></flux:button>
            </flux:modal.trigger>
        </div>
    </div>
    <livewire:tasks::components.project.log />
    <livewire:tasks::components.project.blueprint :project="$project" />
    <x-tasks::project.settings />
</div>
