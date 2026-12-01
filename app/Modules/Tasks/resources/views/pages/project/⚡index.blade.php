<?php

use App\Modules\Tasks\Models\Project;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Project $project;

    public function mount(Project $project): void
    {
        $this->project = auth()->user()->projects()->findOrFail($project->getKey());
    }

    #[On('tasks-changed')]
    #[On('tray-deleted')]
    #[On('project-updated')]
    #[On('tasks-restored')]
    public function refresh(): void
    {
        $this->project->refresh();
    }

    public function render()
    {
        return $this->view()->title($this->project->name);
    }
};
?>

<div>
    <livewire:tasks::components.project.project-header :project="$this->project" />
    <div class="space-y-8">
        @if ($this->project->show_shelves)
            <livewire:tasks::components.project.shelves :project="$this->project" />
        @endif
        <livewire:tasks::components.project.trays :owner="$this->project" />
    </div>
    @if ($this->project->show_shelves)
        <livewire:tasks::components.project.shelves-trash />
    @endif
    <livewire:tasks::components.project.trays-trash />
    <livewire:tasks::components.project.tray-trash />
</div>
