@props(['icon' => 'inbox', 'heading', 'description', 'size' => 'lg'])

@php
    $headingSize = $size === 'sm' ? 'md' : 'lg';
    $textSize = $size === 'sm' ? 'sm' : 'base';
@endphp

<div
    {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-2 p-6 text-center rounded-md']) }}>
    <div class="flex flex-col items-center">
        <flux:icon :name="$icon" class="size-10 text-zinc-600/30 dark:text-zinc-500" aria-hidden="true" />
        <flux:heading :size="$headingSize" variant="subtle">{{ $heading }}</flux:heading>
    </div>
    <flux:text :size="$textSize" variant="subtle" class="max-w-sm">{{ $description }}</flux:text>

    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
