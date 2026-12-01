@php($color = $project->color ?? \App\Modules\Shared\Enums\PaletteColor::Zinc)

<flux:card :highlight="false" variant="outline" body="inset" size="sm" style="{{ $color->cssVariables() }}"
    class="h-full bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_80%)] border-[color-mix(in_oklab,_var(--palette-strong),_var(--palette-tint)_55%)] dark:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_70%)] dark:border-[color-mix(in_oklab,_var(--palette-soft),_transparent_40%)]">
    <flux:card.header>
        <div class="flex items-center gap-2">
            <flux:card.heading size="xl" variant="muted"
                class="text-[var(--palette-strong)] dark:text-[var(--palette-soft-foreground)] font-display">
                Started
            </flux:card.heading>
        </div>
        <flux:card.actions>
            <flux:button icon="{{ $this->runningTask ? 'play' : 'pause' }}" x-on:click="$wire.toggleGlobalTimer"
                wire:key="global-toggle-{{ $this->runningTask ? 'on' : 'off' }}" variant="filled-bordered"
                color="{{ $project->color }}">
                {{ $this->runningTask ? 'Play Last' : 'Pause all' }}
            </flux:button>
        </flux:card.actions>
    </flux:card.header>

    <div wire:sort="moveWorkbenchTask" wire:sort:config="{ forceFallback: true }" class="space-y-1">
        @if ($this->playedTasks->isEmpty())
            <x-ui.empty-state heading="Nothing started yet" description="Start a Workbench task to see it here." />
        @else
            @foreach ($this->playedTasks as $playedTask)
                <x-tasks::project.task :task="$playedTask->task" wire:transition wire:key="unplayed-task-{{ $playedTask->id }}"
                    :tags="$playedTask->task->tags" wire:sort:item="{{ $playedTask->id }}"
                    class="border-[color-mix(in_oklab,_var(--palette-strong),_transparent_80%)] dark:border-[color-mix(in_oklab,_var(--palette-soft-foreground),_transparent_80%)]">
                    <x-slot:actions>
                        <x-tasks::task-timer :task="$playedTask->task" />
                        <flux:toggle
                            wire:key="toggle-{{ $playedTask->id }}-{{ $playedTask->task->runningTimeEntry ? 'on' : 'off' }}"
                            variant="filled" off:icon="play" on:icon="pause"
                            x-on:change="$wire.toggleTimer({{ $playedTask->id }})" iconVariant="outline" size="sm"
                            :checked="$playedTask->task->runningTimeEntry !== null">
                        </flux:toggle>
                        <flux:button.group>
                            <flux:button variant="filled" icon="check"
                                x-on:click="$wire.completeTask({{ $playedTask->id }})" iconVariant="outline"
                                size="sm">
                            </flux:button>
                            <flux:button variant="filled" x-on:click="$wire.removeFromActive({{ $playedTask->id }})"
                                icon="arrow-uturn-right" iconVariant="outline" size="sm">
                            </flux:button>
                        </flux:button.group>
                    </x-slot:actions>
                    </x-project.task>
            @endforeach
        @endif
    </div>
</flux:card>
