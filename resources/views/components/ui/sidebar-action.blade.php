@props(['href', 'activeWhen', 'icon'])

@php
    $isActive = request()->routeIs($activeWhen);
    $label = trim(strip_tags((string) $slot));
@endphp

<a href="{{ $href }}" aria-label="{{ $label }}"
    {{ $attributes->class([
        'flex h-9 min-w-0 items-center gap-1 rounded-sm border px-1 transition-colors collapsed:size-9 collapsed:justify-center collapsed:px-0 font-medium',
        'bg-zinc-50 border-zinc-900/20 dark:bg-zinc-800/60 dark:border-zinc-50/10' => $isActive,
        'border-transparent hover:bg-zinc-50/80 hover:border-zinc-900/10 dark:hover:bg-zinc-800/20 dark:hover:border-zinc-50/10' => !$isActive,
    ]) }}
    @if ($isActive) aria-current="page" @endif>
    <span @class([
        'flex min-w-0 flex-1 items-center gap-1 font-mono text-sm collapsed:flex-none',
        'text-zinc-700 dark:text-white' => $isActive,
        'text-zinc-600 dark:text-zinc-300' => !$isActive,
    ])>
        <flux:icon :name="$icon" class="size-6 collapsed:hidden" />
        <flux:tooltip :content="$label" position="right" class="hidden collapsed:inline-flex">
            <flux:icon :name="$icon" class="size-6" />
        </flux:tooltip>
        <span class="truncate collapsed:hidden">{{ $slot }}</span>
    </span>
</a>
