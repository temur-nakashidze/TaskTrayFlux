@props(['icon' => 'inbox', 'heading', 'description'])

<div
    {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 p-6 text-center border border-zinc-900/10 rounded-md']) }}>
    <div class="flex flex-col items-center">
        <flux:icon :name="$icon" class="size-10 text-zinc-600/30 dark:text-zinc-500" aria-hidden="true" />
        <flux:heading size="lg" variant="subtle">{{ $heading }}</flux:heading>
    </div>
    <flux:text variant="subtle" class="max-w-sm">{{ $description }}</flux:text>

    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
