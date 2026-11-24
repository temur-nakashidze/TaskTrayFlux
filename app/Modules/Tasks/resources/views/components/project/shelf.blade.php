<x-ui.context-menu class="w-full max-w-84">
    <flux:card
        {{ $attributes->merge(['class' => ' max-h-full flex flex-col shrink-0 hover:shadow-none hover:border-accent/30 group-data-[open]:shadow-none group-data-[open]:border-accent/30  transition-colors bg-white/30 dark:bg-zinc-800/30 ']) }}
        :highlight="true"
        variant="soft"
        body="semeless"
        size="md"
    >
        <a
            href="{{ route('shelf', [$shelf->project_id, $shelf]) }}"
            wire:navigate
            class="focus-visible:outline-accent absolute inset-0 rounded-[inherit] focus-visible:outline-2"
            aria-label="Open {{ $shelf->name }}"
        ></a>
        <flux:card.header class="group/shelf shrink-0">
            <div class="flex items-center gap-2">
                <x-ui.handle parent="shelf" />
                <div class="flex items-center gap-4">
                    <x-ui.input-ghost
                        wire:key="shelf-name-{{ $shelf->id }}"
                        focus-on="shelf-added"
                        :focus-id="$shelf->id"
                        :value="$shelf->name"
                        maxlength="255"
                        x-on:save="$wire.renameShelf({{ $shelf->id }}, $event.detail)"
                        class="font-display z-20 text-xl font-medium text-zinc-700 dark:text-zinc-200"
                    />
                </div>
            </div>
        </flux:card.header>
        <flux:card.body class="py-0">
            <flux:field>
                <flux:progress value="{{ $shelf->progress }}" class="h-2.5" color="{{ $color }}" />
                <flux:text class="text-xs">Completed {{ $shelf->completed_tasks_count }} of {{ $shelf->tasks_count }} tasks...</flux:text>
            </flux:field>
        </flux:card.body>
        <flux:card.footer>
            <div class="flex items-center gap-3 text-sm text-zinc-500/50">
                <div class="flex items-center gap-1">
                    <flux:icon.inbox class="size-4" />
                    3
                </div>
                <flux:spacer />
                <div class="flex items-center gap-1">
                    <flux:icon.clock class="size-4" />
                    ~3h 20m
                </div>
            </div>
        </flux:card.footer>
    </flux:card>
    <x-slot:menu>
        <x-ui.context-menu.item variant="danger" wire:click="deleteShelf({{ $shelf->id }})" icon="trash">
            Delete
        </x-ui.context-menu.item>
    </x-slot:menu>
</x-ui.context-menu>
