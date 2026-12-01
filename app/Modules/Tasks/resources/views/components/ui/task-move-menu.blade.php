<div
    x-on:mouseenter="keepOpen()"
    x-on:mouseleave="scheduleClose()"
    x-on:task-move-reposition.window="repositionOpenMenus()"
    x-on:resize.window="repositionOpenMenus()"
    x-on:scroll.window.passive="closeMenus()"
    x-on:keydown.escape.window="closeMenus()"
    x-on:livewire:navigating.window="closeMenus()"
>
    <div
        x-ref="projectsMenu"
        popover="manual"
        x-on:mouseenter="keepOpen()"
        x-on:mouseleave="scheduleClose()"
        class="fixed inset-auto z-[60] m-0 max-h-[calc(100vh-1rem)] min-w-52 max-w-72 overflow-y-auto rounded-md border border-zinc-200 bg-white p-1.5 text-zinc-700 shadow-lg dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 [&:not(:popover-open)]:hidden"
    >
        <template x-for="project in projects" :key="`move-project-${project.id}`">
            <button
                type="button"
                x-on:mouseenter="showProject(project, $el)"
                x-on:focus="showProject(project, $el)"
                x-on:click="moveTo(project.trays[0]?.id)"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700"
                :class="project.trays.length === 0 ? 'text-zinc-400 dark:text-zinc-500' : ''"
                :aria-disabled="project.trays.length === 0"
                :title="project.trays.length === 0 ? 'Choose a shelf with trays' : `Move to ${project.name}'s first tray`"
            >
                <flux:icon name="briefcase-ph" variant="duotone" class="size-4 shrink-0" />
                <span x-text="project.name" class="min-w-0 flex-1 truncate"></span>
                <flux:icon name="chevron-right" variant="micro" class="size-3.5 shrink-0 text-zinc-400" />
            </button>
        </template>
        <div x-show="projects.length === 0" class="px-2 py-1.5 text-sm text-zinc-500">
            No other projects with trays
        </div>
    </div>

    <div
        x-ref="projectMenu"
        popover="manual"
        x-on:mouseenter="keepOpen()"
        x-on:mouseleave="scheduleClose()"
        class="fixed inset-auto z-[60] m-0 max-h-[calc(100vh-1rem)] min-w-52 max-w-72 overflow-y-auto rounded-md border border-zinc-200 bg-white p-1.5 text-zinc-700 shadow-lg dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 [&:not(:popover-open)]:hidden"
    >
        <div class="px-2 py-1 text-xs font-medium text-zinc-400" x-text="activeProject?.name"></div>
        <template x-for="tray in activeProject?.trays ?? []" :key="`move-project-tray-${tray.id}`">
            <button
                type="button"
                x-on:click="moveTo(tray.id)"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700"
            >
                <flux:icon name="inbox" variant="micro" class="size-4 shrink-0 text-zinc-400" />
                <span x-text="tray.name" class="min-w-0 flex-1 truncate"></span>
            </button>
        </template>
        <template x-for="shelf in activeProject?.shelves ?? []" :key="`move-shelf-${shelf.id}`">
            <button
                type="button"
                x-on:mouseenter="showShelf(shelf, $el)"
                x-on:focus="showShelf(shelf, $el)"
                x-on:click="moveTo(shelf.trays[0]?.id)"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700"
            >
                <flux:icon name="squares-2x2" variant="micro" class="size-4 shrink-0 text-zinc-400" />
                <span x-text="shelf.name" class="min-w-0 flex-1 truncate"></span>
                <flux:icon name="chevron-right" variant="micro" class="size-3.5 shrink-0 text-zinc-400" />
            </button>
        </template>
    </div>

    <div
        x-ref="shelfMenu"
        popover="manual"
        x-on:mouseenter="keepOpen()"
        x-on:mouseleave="scheduleClose()"
        class="fixed inset-auto z-[60] m-0 max-h-[calc(100vh-1rem)] min-w-52 max-w-72 overflow-y-auto rounded-md border border-zinc-200 bg-white p-1.5 text-zinc-700 shadow-lg dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 [&:not(:popover-open)]:hidden"
    >
        <div class="px-2 py-1 text-xs font-medium text-zinc-400" x-text="activeShelf?.name"></div>
        <template x-for="tray in activeShelf?.trays ?? []" :key="`move-shelf-tray-${tray.id}`">
            <button
                type="button"
                x-on:click="moveTo(tray.id)"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-700"
            >
                <flux:icon name="inbox" variant="micro" class="size-4 shrink-0 text-zinc-400" />
                <span x-text="tray.name" class="min-w-0 flex-1 truncate"></span>
            </button>
        </template>
    </div>
</div>
