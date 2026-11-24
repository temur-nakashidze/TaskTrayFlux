<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main
        inset
        class="ml-0! rounded-lg! border-zinc-200/60 bg-zinc-50/50 px-8! pt-0! pb-8! shadow-none! dark:border-zinc-800/60 dark:bg-zinc-900"
    >
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
