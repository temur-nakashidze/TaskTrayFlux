@props(['module', 'title', 'cloak' => false])

<section x-show="activeModule === '{{ $module }}'" @if ($cloak) x-cloak @endif
    class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto w-full">
    <div class="flex items-center justify-between mt-4 mb-3">
        <div x-bind:class="contextualSidebarCollapsed ? 'hidden' : 'block'">
            <flux:heading size="xl" class="font-display!" variant="muted">{{ $title }}</flux:heading>
        </div>
        <flux:button size="sm" variant="subtle" x-on:click="contextualSidebarCollapsed = !contextualSidebarCollapsed"
            icon="sidebar-ph">
        </flux:button>
    </div>

    {{ $slot }}
</section>
