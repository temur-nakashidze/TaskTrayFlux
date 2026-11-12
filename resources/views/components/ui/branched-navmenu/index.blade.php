@props([
    'label' => null,
    'href' => null,
    'sort' => null,
    'sortGroup' => null,
    'branchCount' => 0,
    'nested' => false,
    'hrefLabel' => null,
])

<nav>
    @unless ($nested)
        <div class="flex items-center justify-between">
            @if ($href)
                <a href="{{ $href }}" wire:navigate
                    @if ($hrefLabel) aria-label="{{ $hrefLabel }}" @endif
                    class="flex items-center gap-2">
                @else
                    <flux:heading size="md" class="flex items-center gap-2 text-zinc-500 dark:text-zinc-200">
            @endif

            @isset($icon)
                <span class="size-6 shrink-0 [&>svg]:size-full">{{ $icon }}</span>
            @endisset

            {{ $label }}

            @if ($href)
                </a>
            @else
                </flux:heading>
            @endif

            @isset($action)
                <div>{{ $action }}</div>
            @endisset
        </div>
    @endunless

    {{-- Branches --}}
    <div @class(['relative', 'ml-3 mt-2' => !$nested, 'mt-0' => $nested])>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0">
            @for ($branchIndex = 0; $branchIndex < $branchCount; $branchIndex++)
                <div
                    class="relative h-9 py-0.5
                        after:absolute after:left-0 after:top-0 after:h-1/2 after:w-4
                        after:rounded-bl-xl after:border-b after:border-l after:border-zinc-200
                        dark:after:border-zinc-800
                        first:after:-top-1.5 first:after:h-[calc(50%+0.375rem)]
                        before:absolute before:left-0 before:top-2 before:-bottom-0.5
                        before:border-l before:border-zinc-200 dark:before:border-zinc-800
                        last:before:hidden">
                </div>
            @endfor
        </div>

        <ul @if ($sort) wire:sort="{{ $sort }}" wire:sort:config="{ forceFallback: true }"
                @if ($sortGroup) wire:sort:group="{{ $sortGroup }}" @endif
            @endif
            class="branched-navmenu-list relative z-10 text-sm">
            {{ $slot }}
        </ul>
    </div>
</nav>
