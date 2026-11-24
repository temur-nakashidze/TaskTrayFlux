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
    :href="route('quiz.folder', $folder->id)"
    :expandable="$hasChildren"
    :expanded="$isExpanded"
    :contains-active="$isExpanded"
    icon="folder-ph"
    context
>
    <x-slot:count>
        @if ($folder->quizzes_count > 0)
            <flux:badge icon="graduation-cap-ph" size="sm">{{ $folder->quizzes_count }}</flux:badge>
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
            wire:confirm="Delete this folder? Its tests and subfolders will be moved to its parent folder."
        >
            Delete
        </x-ui.context-menu.item>
    </x-slot:context-menu>

    @if ($hasChildren)
        <x-slot:children>
            <div class="collapsed:ml-0 ml-6">
                <x-ui.branched-navmenu nested sort="moveFolder" :sort-group="'quiz-folders-'.$folder->id">
                    @foreach ($children as $childNode)
                        @include('quiz::components.sidebar.folder-node', [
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
