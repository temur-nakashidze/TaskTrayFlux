<?php

use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Shelf;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Project $project;

    public Shelf $shelf;

    public function mount(Project $project, Shelf $shelf)
    {
        $this->project = auth()->user()->projects()->findOrFail($project->getKey());
        $this->shelf = $this->project->shelves()->findOrFail($shelf->getKey());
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
    <livewire:tasks::components.project.project-header :project="$this->project" :shelf="$this->shelf" />
    <div class="-mx-6 -mt-6 space-y-2">
        <livewire:tasks::components.project.trays :owner="$this->shelf" />
    </div>
    <livewire:tasks::components.project.trays-trash />
    <livewire:tasks::components.project.tray-trash />
</div>
