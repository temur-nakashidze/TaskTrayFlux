@php
    $folder = $node['folder'];
    $children = $node['children'];
    $hasChildren = $children !== [];
    $isCurrent = $activeFolderId === $folder->id;
    $isExpanded = in_array($folder->id, $expandedFolderIds, true);
@endphp

<x-ui.branched-navmenu.item
    :item-id="$folder->id"
    :label="$folder->name"
    :active="$isCurrent"
    :href="route('notes.folder', $folder->id)"
    :expandable="$hasChildren"
    :expanded="$isExpanded"
    :contains-active="$isExpanded"
    icon="folder-ph"
    context
>
    <x-slot:count>
        @php
            $noteCount = $node['folder']->notes_count;
        @endphp
        @if ($noteCount > 0)
            <flux:badge icon="note-ph" size="sm">{{ $noteCount }}</flux:badge>
        @endif
    </x-slot:count>

    <x-slot:context-menu>
        <x-ui.context-menu.item icon="folder-plus" wire:click="openCreateFolder({{ $folder->id }})">
            New subfolder
        </x-ui.context-menu.item>
        <x-ui.context-menu.item icon="pencil" wire:click="openRenameFolder({{ $folder->id }})">
            Rename
        </x-ui.context-menu.item>
        <x-ui.context-menu.item
            icon="trash"
            danger
            wire:click="deleteFolder({{ $folder->id }})"
            wire:confirm="Move this folder, its nested folders, and its notes to trash?"
        >
            Delete
        </x-ui.context-menu.item>
    </x-slot:context-menu>

    @if ($hasChildren)
        <x-slot:children>
            {{-- visibility + animation now live in the item component --}}
            <div class="collapsed:ml-0 ml-6">
                <x-ui.branched-navmenu nested sort="moveFolder" :sort-group="'note-folders-'.$folder->id">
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
