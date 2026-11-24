<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main
        inset
        class="rounded-lg! border-zinc-200/60 bg-zinc-50/50 px-0! py-0! shadow-none! dark:border-zinc-800/60 dark:bg-zinc-800/30"
    >
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
