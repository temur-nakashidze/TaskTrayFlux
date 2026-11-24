<?php

use App\Modules\Tasks\Actions\Blueprint\CreateBlueprint;
use App\Modules\Tasks\Actions\Project\CreateProject;
use App\Modules\Tasks\Actions\Project\DeleteProject;
use App\Modules\Tasks\Actions\Project\UpdateProject;
use App\Modules\Tasks\Models\Project;
use Flux\Flux;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public ?int $selectedId = null;

    public bool $deletingCurrent = false;

    #[Locked]
    public ?string $routeName = null;

    #[Locked]
    public ?int $routeProjectId = null;

    public string $selectedTemplate = 'default';

    #[Validate('string|min:2')]
    public string $projectName = '';

    public ?string $projectColor = null;

    public function mount(): void
    {
        $this->routeName = request()->route()?->getName();

        $project = request()->route('project');

        $this->routeProjectId = match (true) {
            $project instanceof Model => (int) $project->getKey(),
            $project !== null => (int) $project,
            default => null,
        };
    }

    #[Computed]
    public function projects()
    {
        return auth()
            ->user()
            ->projects()
            ->ordered()
            ->with([
                'trays' => fn ($q) => $q->ordered(),
                'shelves' => fn ($q) => $q->ordered(),
            ])
            ->withExists('workbench')
            ->withCount('workbenchTasks')
            ->get();
    }

    public function moveProject(int $id, int $position): void
    {
        auth()->user()->projects()->findOrFail($id)->moveToPosition($position);
    }

    #[Computed]
    public function templates(): array
    {
        return collect(config('projects.templates'))->map(fn ($t, $key) => ['key' => $key, 'label' => $t['label']])->values()->all();
    }

    #[Computed]
    public function deleting(): ?Project
    {
        return $this->selectedId
            ? auth()
                ->user()
                ->projects()
                ->withCount(['trays', 'tasks'])
                ->find($this->selectedId)
            : null;
    }

    public function createProject(CreateProject $action)
    {
        $this->validate();
        $name = $this->projectName;
        $template = $this->selectedTemplate;

        $trays = config("projects.templates.{$template}.trays");
        abort_if($trays === null, 422);

        $project = $action->handle(auth()->user(), $name, $this->projectColor, $trays);

        return $this->redirectRoute('project', $project, navigate: true);
    }

    public function setProject(Project $project)
    {
        $project = auth()->user()->projects()->findOrFail($project->getKey());
        $this->selectedId = $project->id;
        $this->projectName = $project->name;
        $this->projectColor = $project->color->value;
        $this->modal('edit-project')->show();
    }

    public function editProject(UpdateProject $action): void
    {
        $project = auth()->user()->projects()->findOrFail($this->selectedId);
        $action->handle($project, $this->projectName, $this->projectColor);
        $this->modal('edit-project')->close();
        $this->dispatch('project-updated');
    }

    public function confirmDelete(int $id, bool $current = false): void
    {
        auth()->user()->projects()->findOrFail($id);
        $this->selectedId = $id;
        $this->deletingCurrent = $current;
        $this->modal('delete-project')->show();
    }

    public function deleteProject(DeleteProject $action)
    {
        $project = auth()->user()->projects()->findOrFail($this->selectedId);

        $action->handle($project);

        $current = $this->deletingCurrent;
        $this->reset('selectedId', 'deletingCurrent');
        unset($this->projects);

        if ($current) {
            return $this->redirectRoute('dashboard', navigate: true);
        }
        $this->dispatch('timer-changed');
        $this->dispatch('workbench-updated');
        $this->modal('delete-project')->close();
    }

    public function addBlueprint(CreateBlueprint $action, Project $project)
    {
        $project = auth()->user()->projects()->findOrFail($project->getKey());
        $action->handle($project);
    }

    #[On('workbench-updated')]
    public function refreshWorkbenchCounts(): void {}
};
?>

<div x-data="newProject({{ \Illuminate\Support\Js::from($this->templates) }})">
    <x-ui.branched-navmenu
        label="Projects"
        sort="moveProject"
        sort-group="branched-projects"
        :branch-count="$this->projects->count()"
    >
        <x-slot:icon>
            <flux:icon name="briefcase-ph" variant="duotone" />
        </x-slot:icon>

        <x-slot:action>
            <flux:modal.trigger name="add-project">
                <flux:button icon="plus" variant="ghost" size="xs" aria-label="New project" />
            </flux:modal.trigger>
        </x-slot:action>
        @forelse ($this->projects as $project)
            @php
                $isCurrent =
                    in_array($routeName, ['project', 'workbench', 'blueprint', 'shelf'], true) &&
                    $routeProjectId === (int) $project->getKey();
            @endphp
            <x-ui.branched-navmenu.item
                :item-id="$project->id"
                :label="$project->name"
                :active="$isCurrent"
                :href="route('project', $project)"
                :color="$project->color"
                handle
                context
            >
                <x-slot:count>
                    @if ($project->workbench_exists)
                        <flux:button
                            :href="$isCurrent && $routeName === 'workbench' ? null : route('workbench', $project)"
                            :disabled="$isCurrent && $routeName === 'workbench'"
                            size="xs"
                            variant="filled-bordered"
                            color="{{ $project->color }}"
                        >
                            {{ $project->workbench_tasks_count }}
                        </flux:button>
                    @endif
                </x-slot:count>
                <x-slot:context-menu>
                    <x-ui.context-menu.item icon="square-dashed-text" wire:click="addBlueprint({{ $project->id }})">
                        Create Blueprint
                    </x-ui.context-menu.item>
                    <x-ui.context-menu.item icon="pencil" wire:click="setProject({{ $project->id }})">
                        Edit
                    </x-ui.context-menu.item>

                    <x-ui.context-menu.item
                        icon="trash"
                        danger
                        x-on:click="$wire.confirmDelete({{ $project->id }}, {{ $isCurrent ? 'true' : 'false' }})"
                    >
                        Delete
                    </x-ui.context-menu.item>
                </x-slot:context-menu>
            </x-ui.branched-navmenu.item>

        @empty
            <x-ui.empty-state
                icon="panels-top-left"
                heading="No projects yet"
                description="Create a project to start organizing your trays and tasks."
                class="py-6 in-data-flux-sidebar-collapsed-desktop:hidden"
            >
                <x-slot:action>
                    <flux:modal.trigger name="add-project">
                        <flux:button icon="plus" size="sm" variant="filled">Create project</flux:button>
                    </flux:modal.trigger>
                </x-slot:action>
            </x-ui.empty-state>
        @endforelse
    </x-ui.branched-navmenu>

    <flux:modal name="delete-project" class="min-w-88">
        @if ($this->deleting)
            <div class="space-y-4">
                <flux:heading size="lg">Delete "{{ $this->deleting->name }}"?</flux:heading>
                <flux:text>
                    This permanently deletes {{ $this->deleting->trays_count }} trays and {{ $this->deleting->tasks_count }} tasks,
                    including their time entries. This can't be undone.
                </flux:text>
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button variant="danger" wire:click="deleteProject">Delete</flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    @include('tasks::components.sidebar.edit-modal')
    @include('tasks::components.sidebar.create-modal')
</div>
