<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main inset
        class="bg-zinc-50/50 dark:bg-zinc-900 pt-0! px-8! pb-8! border-zinc-200/60 dark:border-zinc-800/60 shadow-none! rounded-lg!">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
