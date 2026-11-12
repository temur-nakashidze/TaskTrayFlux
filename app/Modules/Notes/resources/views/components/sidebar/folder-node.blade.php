@php
    $folder = $node['folder'];
    $children = $node['children'];
    $hasChildren = $children !== [];
    $isCurrent = $activeFolderId === $folder->id;
    $isExpanded = in_array($folder->id, $expandedFolderIds, true);
@endphp

<x-ui.branched-navmenu.item :item-id="$folder->id" :active="$isCurrent" :href="route('notes.index', ['folder' => $folder->id])" :expandable="$hasChildren" :expanded="$isExpanded"
    context>
    <span>{{ $folder->name }}</span>

    <x-slot:count>
        @if ($hasChildren)
            <flux:button size="xs" variant="subtle" icon="chevron-down" wire:sort:ignore
                x-on:click.stop="expanded = ! expanded" x-bind:aria-expanded="expanded"
                aria-label="Toggle {{ $folder->name }} subfolders" class="transition-transform"
                x-bind:class="{ '-rotate-180': expanded }">
            </flux:button>
        @endif
    </x-slot:count>

    <x-slot:context-menu>
        <x-ui.context-menu.item icon="folder-plus" wire:click="openCreateFolder({{ $folder->id }})">
            New subfolder
        </x-ui.context-menu.item>
        <x-ui.context-menu.item icon="pencil" wire:click="openRenameFolder({{ $folder->id }})">
            Rename
        </x-ui.context-menu.item>
        <x-ui.context-menu.item icon="trash" danger wire:click="deleteFolder({{ $folder->id }})"
            wire:confirm="Move this folder, its nested folders, and its notes to trash?">
            Delete
        </x-ui.context-menu.item>
    </x-slot:context-menu>

    @if ($hasChildren)
        <x-slot:children>
            <div x-show="expanded" x-collapse.duration.100ms x-cloak class="ml-3">
                <x-ui.branched-navmenu nested sort="moveFolder" :sort-group="'note-folders-' . $folder->id" :branch-count="count($children)">
                    @foreach ($children as $childNode)
                        @include('notes::components.sidebar.folder-node', [
                            'node' => $childNode,
                            'activeFolderId' => $activeFolderId,
                            'expandedFolderIds' => $expandedFolderIds,
                        ])
                    @endforeach
                </x-ui.branched-navmenu>
            </div>
        </x-slot:children>
    @endif
</x-ui.branched-navmenu.item>
