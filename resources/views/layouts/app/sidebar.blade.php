<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body x-data="{
    activeModule: Alpine.$persist('task').as('sidebar-module'),
    contextualSidebarCollapsed: Alpine.$persist(false).as('contextual-sidebar-collapsed'),
}" class="min-h-screen bg-zinc-100 subpixel-antialiased dark:bg-zinc-900">
    <flux:sidebar x-bind:class="contextualSidebarCollapsed ? 'w-37!' : 'w-80'"
        class="w-84 gap-0! overflow-x-clip bg-zinc-100 px-0 py-0 transition-[width] duration-300 ease-in-out motion-reduce:transition-none dark:bg-zinc-900"
        style="view-transition-name: sidebar" sticky collapsible="mobile">
        <div class="flex min-h-0 flex-1">
            <div
                class="my-2 ml-2 flex shrink-0 flex-col items-center rounded-sm border border-zinc-200/70 bg-zinc-50/80 p-3 shadow-md shadow-zinc-800/5 dark:border-zinc-800 dark:bg-zinc-800/50">
                <x-app-logo :sidebar="true" />

                <x-ui.module-switcher model="activeModule">
                    <x-ui.module-switcher.item value="task" label="Task module" icon="kanban-ph" />
                    <x-ui.module-switcher.item value="notes" label="Notes module" icon="note-ph" />
                    <x-ui.module-switcher.item value="quiz" label="Tests module" icon="graduation-cap-ph" />
                </x-ui.module-switcher>

                <div class="mt-auto flex flex-col items-center gap-1">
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
                class="flex h-full flex-1 flex-col px-4 py-7">
                <section x-show="activeModule === 'task'" class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto">
                    <div class="mb-6 flex items-center gap-2">
                        <flux:heading size="xl" class="font-display!"
                            x-bind:class="contextualSidebarCollapsed ? 'hidden' : 'block'" variant="muted">Tasks
                        </flux:heading>
                        <flux:icon name="kanban-ph" variant="duotone" />
                    </div>
                    <livewire:tasks::components.sidebar.projects-list />
                    <livewire:tagging::components.sidebar.manager module="task" />
                </section>

                <section x-show="activeModule === 'notes'" x-cloak
                    class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto">
                    <div x-bind:class="contextualSidebarCollapsed ? 'hidden' : 'block mb-6'">
                        <flux:heading size="xl" class="font-display!" variant="muted">Notes</flux:heading>
                    </div>
                    <livewire:notes::components.sidebar.folders />
                    <livewire:tagging::components.sidebar.manager module="notes" />
                </section>

                <section x-show="activeModule === 'quiz'" x-cloak
                    class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto">
                    <livewire:quiz::components.sidebar.folders />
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
        <livewire:tasks::components.running-timer />
    @endpersist

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
