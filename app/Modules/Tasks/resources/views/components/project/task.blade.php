@props(['task', 'toggleColor', 'tags', 'actions' => null, 'completed' => false, 'context' => null, 'move' => false])

<flux:card.body
    {{
        $attributes->merge([
            'class' => Arr::toCssClasses([
                'group/task relative dark:bg-zinc-800 p-2! rounded-sm!',
                'rounded-sm! bg-white/70 dark:bg-zinc-900/70 opacity-70' => $completed,
            ]),
        ])
    }}
    data-task-card
>
    <x-ui.context-menu>
        <x-slot:menu>
            <x-ui.context-menu.item icon="notebook-pen" x-on:click="$wire.redactingNote({{ $task->id }})">
                Add Note</x-ui.context-menu.item>
            <x-ui.context-menu.item icon="list-tree" x-on:click="$wire.addCut({{ $task->id }})">
                Add Cut</x-ui.context-menu.item>
            @if ($move)
                <x-ui.context-menu.item
                    icon="arrow-right"
                    x-on:mouseenter="$dispatch('task-move-open', { taskId: {{ $task->id }}, trigger: $el })"
                    x-on:mouseleave="$dispatch('task-move-close')"
                    x-on:focusin="$dispatch('task-move-open', { taskId: {{ $task->id }}, trigger: $el })"
                    x-on:click.stop.prevent="$dispatch('task-move-open', { taskId: {{ $task->id }}, trigger: $el })"
                >
                    Move to...
                </x-ui.context-menu.item>
            @endif
            <x-ui.context-menu.item icon="trash" wire:click="deleteTask({{ $task->id }})" danger>
                Delete</x-ui.context-menu.item>
        </x-slot:menu>

        <div class="group/parent relative flex items-start justify-between">
            <div class="mt-2 -ml-1">
                <x-ui.handle />
            </div>

            <x-ui.textarea-ghost
                :value="$task->title"
                x-on:save="$wire.renameTask({{ $task->id }}, $event.detail)"
                :class="Arr::toCssClasses(['mt-1 ml-0.5 mr-1', 'line-through' => $completed])"
            />

            @if ($actions)
                <div class="flex items-center gap-2">
                    @if ($task->note)
                        <flux:button
                            variant="subtle"
                            size="xs"
                            icon="notebook-text"
                            x-on:click="$wire.redactingNote({{ $task->id }})"
                            class="opacity-80!"
                        />
                    @endif
                    {{ $actions }}
                </div>
            @endif
        </div>
    </x-ui.context-menu>
    @if ($task->cuts->isNotEmpty())
        <div wire:sort="moveCut" wire:sort:config="{ forceFallback: true }" class="mt-2 space-y-1">
            @foreach ($task->cuts as $cut)
                @php
                    $cutCompleted = $cut->completed_at == ! null;
                @endphp
                <flux:card
                    wire:sort:item="{{ $cut->id }}"
                    wire:key="cut-{{ $cut->id }}"
                    size="xs"
                    variant="soft"
                    class="group/cut rounded-sm p-1.5"
                >
                    <div class="flex items-start gap-1">
                        <flux:icon.grip-vertical
                            wire:sort:handle
                            variant="micro"
                            class="mt-1 cursor-grab text-zinc-500 opacity-15 transition-opacity group-hover/cut:opacity-80"
                        />
                        <x-ui.textarea-ghost
                            :value="$cut->title"
                            :class="Arr::toCssClasses(['text-zinc-500! mt-0.5', 'line-through' => $cutCompleted])"
                            x-on:save="$wire.renameCut({{ $cut->id }}, $event.detail)"
                        />

                        @if (! $cutCompleted && ! $completed)
                            <flux:button
                                icon="check"
                                x-on:click="$wire.completeCut({{ $cut->id }})"
                                variant="filled"
                                class="shrink-0"
                                size="xs"
                            />
                        @endif
                        @if (! $completed && $cutCompleted)
                            <flux:button
                                icon="arrow-uturn-up"
                                x-on:click="$wire.restoreCut({{ $cut->id }})"
                                variant="filled"
                                class="shrink-0"
                                size="xs"
                            />
                        @endif
                    </div>
                </flux:card>
            @endforeach
        </div>
    @endif
    <x-tagging::ui.badges :tags="$tags" class="mt-3" />
</flux:card.body>
