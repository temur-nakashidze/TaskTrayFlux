<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body x-data="{ activeModule: Alpine.$persist('task').as('sidebar-module'), contextualSidebarCollapsed: Alpine.$persist(false).as('contextual-sidebar-collapsed') }" class="min-h-screen bg-zinc-100 subpixel-antialiased dark:bg-zinc-900">
    <flux:sidebar x-bind:class="contextualSidebarCollapsed ? 'w-28!' : 'w-80'"
        class="w-80 overflow-x-clip bg-zinc-100 px-0 transition-[width] gap-0! py-0 duration-300 ease-in-out motion-reduce:transition-none dark:bg-zinc-950"
        style="view-transition-name: sidebar" sticky collapsible="mobile">
        {{-- <flux:sidebar.header class="border-b border-zinc-200/50 px-4 py-3 dark:border-zinc-800/60">
            <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                <a href="{{ route('dashboard') }}" wire:navigate aria-label="{{ config('app.name', 'TaskTray') }}"
                    class="flex size-10 shrink-0 items-center justify-center rounded-md text-zinc-700">
                    <x-app-logo-icon class="size-8 fill-zinc-600 text-white dark:text-black" />
                </a>

                <flux:button size="sm" variant="subtle"
                    x-on:click="contextualSidebarCollapsed = !contextualSidebarCollapsed" icon="sidebar-ph">
                </flux:button>
            </div>
        </flux:sidebar.header> --}}

        <div class="flex min-h-0 flex-1">
            <div
                class="flex shrink-0 flex-col items-center bg-white/60 border border-zinc-200/70 dark:border-zinc-800 p-3 my-2 ml-2 rounded-md">

                <x-app-logo :sidebar="true" />

                <nav aria-label="Modules" class="flex w-full flex-col items-center gap-2 mt-4">
                    <button type="button" x-on:click="activeModule = 'task'"
                        x-bind:aria-pressed="activeModule === 'task'"
                        x-bind:class="activeModule === 'task' ?
                            'bg-white text-zinc-900 shadow-sm dark:bg-zinc-800 dark:text-white' :
                            'text-zinc-500 hover:bg-white/70 dark:text-zinc-400 dark:hover:bg-zinc-800/70'"
                        class="flex size-10 items-center justify-center rounded-md transition-colors"
                        aria-label="Task module" title="Task module">
                        <flux:icon.inbox class="size-5" />
                    </button>
                    <button type="button" x-on:click="activeModule = 'notes'"
                        x-bind:aria-pressed="activeModule === 'notes'"
                        x-bind:class="activeModule === 'notes' ?
                            'bg-white text-zinc-900 shadow-sm dark:bg-zinc-800 dark:text-white' :
                            'text-zinc-500 hover:bg-white/70 dark:text-zinc-400 dark:hover:bg-zinc-800/70'"
                        class="flex size-10 items-center justify-center rounded-md transition-colors"
                        aria-label="Notes module" title="Notes module">
                        <flux:icon.document-text class="size-5" />
                    </button>
                </nav>

                <div class="mt-auto flex flex-col items-center gap-1 ">
                    <x-ui.theme-picker compact />

                    <flux:dropdown position="top" align="start">

                        <flux:profile :initials="auth()->user()->initials()" :chevron="false" avatar:size="md" />

                        <flux:menu>
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()" />
                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                            <flux:menu.separator />
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('Settings') }}
                            </flux:menu.item>
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                                    class="w-full cursor-pointer" data-test="logout-button">
                                    {{ __('Log out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>

            <div id="sidebar-context-panel"
                x-bind:data-flux-sidebar-collapsed-desktop="contextualSidebarCollapsed ? '' : null"
                class="flex min-h-0 min-w-0 flex-1 flex-col py-7 pl-5 pr-3 my-1 border-l-0 rounded-r-md">
                <section x-show="activeModule === 'task'" x-cloak class="flex min-h-0 flex-1 flex-col gap-4 ">
                    <livewire:task::components.sidebar.projects-list />
                    <livewire:task::components.sidebar.tags />
                    <livewire:task::components.sidebar.tags />
                    <livewire:task::components.sidebar.tags />
                </section>
                <section x-show="activeModule === 'notes'" x-cloak class="min-h-0 flex-1 overflow-y-auto">
                    <livewire:notes::components.sidebar.folders />
                </section>

            </div>
        </div>
    </flux:sidebar>

    <livewire:notes::components.sidebar.trash-modal />

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('Log out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    @persist('running-timer')
        <livewire:task::components.running-timer />
    @endpersist

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
