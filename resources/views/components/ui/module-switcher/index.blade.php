@props([
    // Name of the Alpine variable (from a parent x-data) that holds the active value.
    // Items read it through @aware, so it only has to be set here.
    'model' => 'activeModule',
    'navLabel' => 'Modules',
])

<nav aria-label="{{ $navLabel }}" {{ $attributes->class('mt-4 flex w-full flex-col items-center gap-2') }}>
    {{ $slot }}
</nav>
