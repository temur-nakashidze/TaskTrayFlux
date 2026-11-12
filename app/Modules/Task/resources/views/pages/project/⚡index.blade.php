<?php
use App\Modules\Task\Models\Project;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Project $project;

    public function mount(Project $project): void
    {
        $this->project = auth()->user()->projects()->findOrFail($project->getKey());
    }

    #[On('tasks-moved')]
    #[On('sidebar-reordered')]
    #[On('tray-created')]
    #[On('tray-deleted')]
    #[On('project-updated')]
    #[On('tasks-restored')]
    public function refresh(): void {}

    public function render()
    {
        return $this->view()->title($this->project->name);
    }
};
?>

<div>

    <livewire:task::components.project.project-header :project="$this->project" />
    <div class="space-y-2 -mx-6 -mt-6 ">
        <livewire:task::components.project.shelves :project="$this->project" />
        <flux:separator variant="subtle" />
        <livewire:task::components.project.trays :owner="$this->project" />
    </div>
    <livewire:task::components.project.shelves-trash />
    <livewire:task::components.project.trays-trash />
    <livewire:task::components.project.tray-trash />
</div>
