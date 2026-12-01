<flux:card body="inset" variant="soft" size="sm">
    <flux:card.header>
        <div class="flex items-center gap-4">
            <flux:heading class="font-display text-accent font-bold! tracking-tight" size="2xl"
                >Drop Zone
            </flux:heading>
            <flux:badge size="lg">{{ $this->dropzoneTaskCount }}</flux:badge>
        </div>
        <flux:card.actions>
            <flux:button variant="filled" icon="arrows-up-down"></flux:button>
        </flux:card.actions>
    </flux:card.header>
    <div class="mb-4">
        <x-tasks::ui.task-router
            :routes="$this->routes"
            :tags="$this->tagOptions"
            x-on:task-submit="$dispatch('add-routed-task', $event.detail)"
        >
            <x-ui.bump-textarea
                wire:key="task-textarea-dropzone"
                rows="1"
                class="rounded-xl! pr-7! pl-4!"
                resize="none"
            >
                <x-slot:placeholder>
                    <flux:icon name="plus" variant="micro" class="text-zinc-400" />
                    <flux:text class="font-medium" variant="subtle">Add Task</flux:text>
                </x-slot:placeholder>
            </x-ui.bump-textarea>
            </x-ui.task-router>
    </div>

    <div class="space-y-2">
        @if ($this->dropzoneTasks->isEmpty())
            <flux:card.body size="sm">
                <x-ui.empty-state
                    heading="No tasks in the Dropzone"
                    description="Tasks without a project belong here. Add one above or route a task here."
                />
            </flux:card.body>
        @else
            @foreach ($this->dropzoneTasks as $task)
                <x-tasks::project.task
                    :task="$task"
                    :toggle-color="\App\Modules\Shared\Enums\PaletteColor::Zinc"
                    move
                    :tags="$task->tags"
                    :completed="$task->completed_at !== null"
                    wire:key="dropzone-task-{{ $task->id }}"
                >
                    <x-slot:actions>
                        @if ($task->completed_at)
                            <flux:button
                                variant="filled"
                                icon="arrow-uturn-up"
                                wire:click="restoreTask({{ $task->id }})"
                                size="sm"
                            />
                        @else
                            <flux:button
                                variant="filled"
                                icon="check"
                                wire:click="completeTask({{ $task->id }})"
                                size="sm"
                            />
                        @endif
                    </x-slot:actions>
                </x-tasks::project.task>
            @endforeach
        @endif
    </div>
</flux:card>
<flux:modal name="update-note" class="min-w-100">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">Add Note</flux:heading>
        </div>

        <flux:textarea spellcheck="false" rows="8" autofocus label="Task note" wire:model="taskNote" />
        <div class="flex gap-2">
            <flux:spacer />
            <flux:modal.close>
                <flux:button variant="ghost">Cancel</flux:button>
            </flux:modal.close>
            <flux:button type="submit" variant="primary" wire:click="updateNote">Save</flux:button>
        </div>
    </div>
</flux:modal>
