<?php
use App\Modules\Tasks\Models\Blueprint;
use App\Modules\Tasks\Models\Project;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Project $project;

    #[Locked]
    public Blueprint $blueprint;

    public function mount(Project $project): void
    {
        $this->project = $project;
        $this->blueprint = $project->blueprint;
    }

    #[Renderless]
    public function saveBlueprintText(int $blueprintId, string $text): void
    {
        // The id comes from the client, so make sure it's the blueprint of this page
        abort_unless($blueprintId === $this->blueprint->getKey(), 404);

        $this->blueprint->update(['text' => $text]);
    }

    #[On('open-project-log')]
    public function open()
    {
        $this->modal('project-log')->show();
    }
};
?>

<div>

    <flux:modal name="project-blueprint" flyout variant="floating" :dismissible="false" class="w-180">
        <flux:heading size="lg">Blueprint</flux:heading>
        <div class="space-y-6">
            <x-inline-editor :id="$blueprint->getKey()" :value="$blueprint->text ?? ''" method="saveBlueprintText"
                placeholder="Write your blueprint… try # for a heading or - for a list" />
        </div>
    </flux:modal>
</div>
