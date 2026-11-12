@props([
    'label' => null,
    'href' => '#',
    'count' => null,
    'active' => false,
    'countIcon' => null,
    'itemId' => null,
    'handle' => false,
    'context' => false,
    'expandable' => false,
    'expanded' => false,
])

<li @if (!is_null($itemId)) wire:key="branched-navmenu-item-{{ $itemId }}" wire:sort:item="{{ $itemId }}" @endif
    @if ($expandable) x-data="{ expanded: @js($expanded) }" @endif
    class="group/branched-navmenu-item relative h-9 py-0.5">

    @if ($context)
        <x-ui.context-menu class="w-full">
    @endif

    <div
        class="ml-4 flex min-w-0 items-center gap-1 rounded-sm transition-colors  {{ $active ? 'bg-white border border-zinc-900/20 dark:bg-zinc-800/60 dark:border-zinc-50/10' : 'hover:bg-zinc-50 dark:hover:bg-zinc-800/20 border border-transparent hover:border-zinc-900/10 dark:hover:border-zinc-50/10' }}">
        @if ($handle)
            <x-ui.handle parent="branched-navmenu-item" />
        @endif

        <a href="{{ $href }}" wire:navigate
            {{ $attributes->class([
                'flex min-w-0 flex-1 items-center justify-between px-2 py-1.5 font-medium',
                'text-zinc-800 dark:text-white' => $active,
                'text-zinc-600 dark:text-zinc-300' => !$active,
            ]) }}
            @if ($active) aria-current="page" @endif>
            <span class="truncate">{{ $label ?? $slot }}</span>
        </a>
        @isset($count)
            @if (trim((string) $count) !== '')
                <div class="shrink-0 pr-1">{{ $count }}</div>
            @endif
        @endisset

    </div>

    @if ($context)
        <x-slot:menu>{{ $contextMenu }}</x-slot:menu>
        </x-ui.context-menu>
    @endif

    @if ($expandable)
        {{ $children }}
    @endif
</li>
