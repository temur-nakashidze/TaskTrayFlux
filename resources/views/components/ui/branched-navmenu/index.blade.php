@props([
    'label' => null,
    'href' => null,
    'sort' => null,
    'sortGroup' => null,
    'nested' => false,
    'hrefLabel' => null,
    // Replaces the default line colour on the ROOT menu, e.g. "[--branch:var(--color-red-300)]"
    'branchLineClass' => null,
])

@php
    $sortAttributes = $sort
        ? array_filter([
            'wire:sort' => $sort,
            'wire:sort:config' => '{ forceFallback: true }',
            'wire:sort:group' => $sortGroup,
        ])
        : [];
@endphp

@if ($nested)
    {{-- Sub-list inside an item's $children slot. Lines are drawn by the items themselves. --}}
    <ul {{ $attributes->merge($sortAttributes)->class('ml-2.5 text-sm') }}>
        {{ $slot }}
    </ul>
@else
    <nav>
        {{-- Collapsed: icon on top, action button below, label stays for screen readers only --}}
        <div class="collapsed:mb-2 collapsed:flex-col collapsed:justify-center collapsed:gap-1 mb-3 flex items-center justify-between">
            @if ($href)
                <a
                    href="{{ $href }}"
                    wire:navigate
                    @if ($hrefLabel) aria-label="{{ $hrefLabel }}" @endif
                    class="flex items-center gap-2"
                >
            @else
                <flux:heading size="md" class="flex items-center gap-2" variant="subtle">
            @endif

            @isset($icon)
                <span class="[&>svg]:size-full size-6 shrink-0">{{ $icon }}</span>
            @endisset

            <span class="collapsed:sr-only">{{ $label }}</span>

            @if ($href)
                </a>
            @else
                </flux:heading>
            @endif

            @isset($action)
                <div>{{ $action }}</div>
            @endisset
        </div>

        {{-- ml-3 = centre of the size-6 heading icon, so the trunk leaves its bottom-left corner --}}
        <ul {{
            $attributes->merge($sortAttributes)->class([
                'ml-3 text-sm collapsed:ml-0 collapsed:flex collapsed:flex-col collapsed:items-center collapsed:gap-1.5',
                $branchLineClass ?? '[--branch:var(--color-zinc-200)] dark:[--branch:var(--color-zinc-800)]',
            ])
        }}>
            {{ $slot }}
        </ul>
    </nav>
@endif
