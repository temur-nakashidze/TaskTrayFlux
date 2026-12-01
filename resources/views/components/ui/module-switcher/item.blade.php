@aware(['model' => 'activeModule'])

@props(['value', 'label' => null, 'icon' => null])

@php
    $active =
        'bg-zinc-100 text-zinc-800 inset-shadow-sm shadow-zinc-800/5 dark:bg-zinc-800 dark:text-white border-zinc-900/15';
    $inactive =
        'text-zinc-500 hover:bg-zinc-100/50 hover:text-zinc-800 border border-transparent hover:border-zinc-900/5 hover:bg-white/70 dark:text-zinc-400 dark:hover:bg-zinc-800/70';
@endphp

<button type="button" x-on:click="{{ $model }} = @js($value)"
    x-bind:aria-pressed="{{ $model }} === @js($value)"
    x-bind:class="{{ $model }} === @js($value) ? @js($active) : @js($inactive)"
    {{ $attributes->class('flex size-10 items-center justify-center rounded-md border border-transparent transition-colors cursor-pointer') }}
    @if ($label) aria-label="{{ $label }}" title="{{ $label }}" @endif>
    @if ($icon)
        <flux:icon :name="$icon" variant="duotone" class="size-7" />
    @endif
    {{ $slot }}
</button>
