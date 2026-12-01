@aware(['nested' => false, 'depth' => 0])
@props([
    'label' => null,
    'href' => '#',
    'count' => null,
    'active' => false,
    'itemId' => null,
    'handle' => false,
    'context' => false,
    'expandable' => false,
    'expanded' => false,
    'icon' => null,
    // Collapsed (rail) state
    'color' => null, // ?PaletteColor: tints initials, hover/active border. null = default zinc look
    'initials' => null, // override, defaults to Initials::make($label)
    'containsActive' => false, // a descendant is the current page: small dot on the square
])

@php
    $isRoot = !$nested; // @aware: nested sub-menus pass `nested`, so only top-level items get a square
    $hasChildren = isset($children) && trim((string) $children) !== '';
    $hasFlyout = $isRoot && $hasChildren;
    $text = $label ?? trim(strip_tags((string) $slot));
    $squareText = $initials ?? \App\Support\Initials::make($text);
    $labelMaxWidth = max(9, 16 - $depth * 2);
@endphp

{{--
    Each <li> draws its own branch:
      ::before = vertical line over the whole <li> (row + all descendants), hidden on the last item
      ::after  = curved elbow into the row centre (row is h-9 = 36px, so the centre is 18px)
    If you change the row height, change after:h-[18px] to half of it.

    Collapsed: top-level items hide their row + lines and show a square instead. Their $children move into a
    popover (top layer), so the sidebar's overflow-x-clip / view-transition-name can't clip it.
--}}
<li @if (!is_null($itemId)) wire:key="branched-navmenu-item-{{ $itemId }}" wire:sort:item="{{ $itemId }}" @endif
    @if ($expandable || $hasFlyout) x-data="branchedNavItem({ expanded: @js($expanded) })" @endif
    @if ($hasFlyout) x-on:mouseenter="showFlyout()"
        x-on:mouseleave="hideFlyout()"
        x-on:focusin="showFlyout()"
        x-on:focusout="if (! $el.contains($event.relatedTarget)) hideFlyout(0);"
        x-on:keydown.escape="hideFlyout(0)" @endif
    @if ($color) style="{{ $color->cssVariables() }}" @endif @class([
        'group/branched-navmenu-item relative pl-4 pb-0.5 before:absolute before:inset-y-0 before:left-0 before:border-l before:border-(color:--branch) last:before:hidden after:absolute after:left-0 after:top-0 after:h-[18px] after:w-4 after:rounded-bl-[10px] after:border-b after:border-l after:border-(color:--branch)',
        'collapsed:pl-0 collapsed:before:hidden collapsed:after:hidden' => $isRoot,
    ])>
    @if ($context)
        <x-ui.context-menu class="w-full">
    @endif

    <div @class([
        'flex h-9 min-w-0 items-center gap-1 rounded-sm border px-1 transition-colors',
        'bg-zinc-50 border-zinc-900/20 dark:bg-zinc-800/60 dark:border-zinc-50/10' =>
            $active && $color === null,
        'border-transparent hover:bg-zinc-50/80 hover:border-zinc-900/20 dark:hover:bg-zinc-800/20 dark:hover:border-zinc-50/10' =>
            !$active && $color === null,
        'bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_80%)] border-[color-mix(in_oklab,_var(--palette-strong),_var(--palette-tint)_55%)] dark:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_70%)] dark:border-[color-mix(in_oklab,_var(--palette-soft),_transparent_40%)]' =>
            $active && $color !== null,
        'border-transparent hover:bg-[color-mix(in_oklab,_var(--palette-tint),_transparent_40%)] hover:border-[color-mix(in_oklab,_var(--palette-strong),_var(--palette-tint)_55%)] dark:hover:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_80%)] dark:hover:border-[color-mix(in_oklab,_var(--palette-soft),_transparent_20%)]' =>
            !$active && $color !== null,
        'collapsed:hidden' => $isRoot,
    ])>
        @if ($expandable)
            <flux:button size="xs" variant="subtle" icon="chevron-down" wire:sort:ignore
                x-on:click.stop="expanded = ! expanded" x-bind:aria-expanded="expanded" class="transition-transform p-0!"
                x-bind:class="{ '-rotate-180': expanded }">
            </flux:button>
        @endif

        @if ($handle)
            <x-ui.handle parent="branched-navmenu-item" />
        @endif

        <a href="{{ $href }}" wire:navigate title="{{ $text }}"
            {{ $attributes->class([
                'flex min-w-0 flex-1 items-center gap-1 font-mono font-medium',
                'text-zinc-700 dark:text-white' => $active && $color === null,
                'text-zinc-600 dark:text-zinc-300' => !$active && $color === null,
                'text-[var(--palette-strong)] dark:text-[var(--palette-soft-foreground)] font-medium' => $active && $color !== null,
                'text-[var(--palette-strong)] dark:text-[var(--palette-muted)]' => !$active && $color !== null,
            ]) }}
            @if ($active) aria-current="page" @endif>
            @if ($icon !== null)
                <flux:icon name="{{ $icon }}" variant="light" class="size-6" />
            @endif
            <span class="min-w-0 truncate" style="max-width: {{ $labelMaxWidth }}ch">{{ $label ?? $slot }}</span>
        </a>

        @isset($count)
            @if (trim((string) $count) !== '')
                <div class="shrink-0 pr-1">{{ $count }}</div>
            @endif
        @endisset
    </div>

    {{-- Collapsed square (top-level items only). Items without children get a tooltip, items with children get the flyout. --}}
    @if ($isRoot)
        @unless ($hasChildren)
            <flux:tooltip :content="$text" position="right" class="hidden collapsed:inline-flex">
            @endunless

            <a href="{{ $href }}" wire:navigate aria-label="{{ $text }}"
                @if ($active) aria-current="page" @endif
                @if ($hasFlyout) data-nav-square aria-haspopup="true" x-on:click="hideFlyout(0)" x-on:contextmenu="
                hideFlyout(0)
            " @endif
                @class([
                    'relative hidden size-9 shrink-0 items-center justify-center rounded-sm border text-xs font-semibold transition-colors collapsed:flex',
                    // default look = your current row styling
                    'bg-zinc-50 border-zinc-900/20 text-zinc-800 dark:bg-zinc-800/60 dark:border-zinc-50/10 dark:text-white' =>
                        $color === null && $active,
                    'border-zinc-900/10 text-zinc-600 hover:bg-zinc-50/80 hover:border-zinc-900/20 dark:border-zinc-50/10 dark:text-zinc-300 dark:hover:bg-zinc-800/30 dark:hover:border-zinc-50/20' =>
                        $color === null && !$active,
                    'bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_80%)] border-[color-mix(in_oklab,_var(--palette-strong),_var(--palette-tint)_55%)] text-[var(--palette-strong)] dark:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_70%)] dark:border-[color-mix(in_oklab,_var(--palette-soft),_transparent_40%)] dark:text-[var(--palette-soft-foreground)]' =>
                        $color !== null && $active,
                    'text-[var(--palette-strong)] hover:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_90%)] hover:border-[color-mix(in_oklab,_var(--palette-strong),_var(--palette-tint)_40%)] border-transparent dark:text-[var(--palette-soft-foreground)] dark:hover:bg-[color-mix(in_oklab,_var(--palette-soft),_transparent_80%)] dark:hover:border-[color-mix(in_oklab,_var(--palette-soft),_transparent_20%)]' =>
                        $color !== null && !$active,
                ])>
                @if ($icon !== null)
                    <flux:icon name="{{ $icon }}" class="size-5" />
                @else
                    {{ $squareText }}
                @endif

                @if ($containsActive && !$active)
                    <span class="absolute right-0.5 bottom-0.5 size-1.5 rounded-full bg-current opacity-70"></span>
                @endif
            </a>
            @unless ($hasChildren)
            </flux:tooltip>
        @endunless
    @endif

    @if ($context)
        <x-slot:menu>{{ $contextMenu }}</x-slot:menu>
        </x-ui.context-menu>
    @endif

    @isset($children)
        @if ($hasFlyout)
            {{--
                Always popover="manual". Expanded: author CSS makes it a plain inline block (UA display:none is overridden).
                Collapsed: it's a fixed flyout in the top layer, hidden until showPopover().
            --}}
            <div x-ref="flyout" data-nav-flyout popover="manual"
                class="collapsed:fixed collapsed:inset-auto collapsed:z-50 collapsed:max-h-[calc(100vh-1rem)] collapsed:w-max collapsed:min-w-52 collapsed:max-w-72 collapsed:overflow-y-auto collapsed:rounded-md collapsed:border collapsed:border-zinc-200 collapsed:bg-white collapsed:p-1.5 collapsed:shadow-lg collapsed:dark:border-zinc-700 collapsed:dark:bg-zinc-800 collapsed:[&:not(:popover-open)]:hidden static m-0 block h-auto w-auto overflow-visible border-0 bg-transparent p-0 text-inherit">
                <a href="{{ $href }}" wire:navigate x-on:click="hideFlyout(0)" @class([
                    'mb-1 hidden items-center gap-2 rounded-sm px-2 py-1.5 text-sm font-medium collapsed:flex',
                    'text-zinc-800 dark:text-white' => $color === null,
                    'text-[var(--palette-strong)] dark:text-[var(--palette-soft-foreground)]' =>
                        $color !== null,
                ])>
                    <span class="truncate" title="{{ $text }}">{{ $text }}</span>
                </a>

                @if ($expandable)
                    {{-- collapsed:block! so the flyout always shows the subtree, whatever the inline expanded state is --}}
                    <div x-show="expanded" class="collapsed:block!"
                        @if (!$expanded) style="display: none" @endif>
                        {{ $children }}
                    </div>
                @else
                    {{ $children }}
                @endif
            </div>
        @elseif ($expandable)
            {{-- inline display:none avoids a flash before Alpine boots; x-show removes it when expanded --}}
            <div x-show="expanded" @if (!$expanded) style="display: none" @endif>{{ $children }}
            </div>
        @else
            {{ $children }}
        @endif
    @endisset
</li>
