<?php

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $activeFolderId = null;

    public bool $showFolderModal = false;

    #[Locked]
    public ?int $editingFolderId = null;

    #[Locked]
    public ?int $parentFolderId = null;

    public string $folderName = '';

    public function mount(): void
    {
        $routeNote = request()->route('note');
        $noteId = match (true) {
            $routeNote instanceof Note => (int) $routeNote->getKey(),
            is_numeric($routeNote) => (int) $routeNote,
            default => null,
        };

        if ($noteId !== null) {
            $this->activeFolderId = auth()->user()->notes()->whereKey($noteId)->value('folder_id');

            return;
        }

        $folderId = request()->query('folder');

        if (is_numeric($folderId)) {
            $this->activeFolderId = auth()->user()->noteFolders()->whereKey($folderId)->value('id');
        }
    }

    /** @return list<array{folder: NoteFolder, children: array}> */
    #[Computed]
    public function folderTree(): array
    {
        $folders = auth()->user()->noteFolders()->ordered()->get();

        return $this->buildFolderTree($folders);
    }

    /**
     * @return list<array{folder: NoteFolder, path: string}>
     */
    #[Computed]
    public function compactFolders(): array
    {
        return $this->flattenFolderTree($this->folderTree);
    }

    /** @return list<int> */
    #[Computed]
    public function expandedFolderIds(): array
    {
        if ($this->activeFolderId === null) {
            return [];
        }

        $folder = auth()->user()->noteFolders()->find($this->activeFolderId);
        $expandedFolderIds = [];

        while ($folder !== null) {
            $expandedFolderIds[] = $folder->id;
            $folder = $folder->parentFolder;
        }

        return $expandedFolderIds;
    }

    public function openCreateFolder(?int $parentFolderId = null): void
    {
        if ($parentFolderId !== null) {
            auth()->user()->noteFolders()->findOrFail($parentFolderId);
        }

        $this->resetValidation();
        $this->editingFolderId = null;
        $this->parentFolderId = $parentFolderId;
        $this->folderName = '';
        $this->showFolderModal = true;
    }

    public function openRenameFolder(int $folderId): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);

        $this->resetValidation();
        $this->editingFolderId = $folder->id;
        $this->parentFolderId = $folder->parent_folder_id;
        $this->folderName = $folder->name;
        $this->showFolderModal = true;
    }

    public function saveFolder(): void
    {
        $this->folderName = trim($this->folderName);
        $validated = $this->validate([
            'folderName' => ['required', 'string', 'max:100'],
        ]);
        $name = $validated['folderName'];

        if ($this->editingFolderId !== null) {
            auth()
                ->user()
                ->noteFolders()
                ->findOrFail($this->editingFolderId)
                ->update(['name' => $name]);
        } else {
            $parentId = $this->parentFolderId;

            if ($parentId !== null) {
                auth()->user()->noteFolders()->findOrFail($parentId);
            }

            auth()
                ->user()
                ->noteFolders()
                ->create([
                    'parent_folder_id' => $parentId,
                    'name' => $name,
                ]);
        }

        $this->closeFolderModal();
        unset($this->folderTree, $this->compactFolders);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteFolder(int $folderId): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);
        $activeFolder = $this->activeFolderId === null ? null : auth()->user()->noteFolders()->find($this->activeFolderId);

        while ($activeFolder !== null && $activeFolder->id !== $folder->id) {
            $activeFolder = $activeFolder->parentFolder;
        }

        DB::transaction(fn () => $folder->delete());

        if ($activeFolder !== null) {
            $this->redirectRoute('notes.index', navigate: true);
        }

        unset($this->folderTree, $this->compactFolders, $this->expandedFolderIds);
        $this->dispatch('notes-folders-updated');
    }

    public function moveFolder(int $folderId, int $position): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);

        $folder->moveToPosition($position);

        unset($this->folderTree, $this->compactFolders);
        $this->dispatch('notes-folders-updated');
    }

    #[On('notes-folders-updated')]
    public function refreshFolders(): void
    {
        unset($this->folderTree, $this->compactFolders, $this->expandedFolderIds);
    }

    public function closeFolderModal(): void
    {
        $this->showFolderModal = false;
        $this->reset('editingFolderId', 'parentFolderId', 'folderName');
    }

    /**
     * @param  Collection<int, NoteFolder>  $folders
     * @return list<array{folder: NoteFolder, children: array}>
     */
    private function buildFolderTree(Collection $folders, ?int $parentId = null): array
    {
        return $folders
            ->where('parent_folder_id', $parentId)
            ->values()
            ->map(
                fn (NoteFolder $folder): array => [
                    'folder' => $folder,
                    'children' => $this->buildFolderTree($folders, $folder->id),
                ],
            )
            ->all();
    }

    /**
     * @param  list<array{folder: NoteFolder, children: array}>  $nodes
     * @return list<array{folder: NoteFolder, path: string}>
     */
    private function flattenFolderTree(array $nodes, string $parentPath = ''): array
    {
        $folders = [];

        foreach ($nodes as $node) {
            $folder = $node['folder'];
            $path = $parentPath === '' ? $folder->name : "{$parentPath} / {$folder->name}";

            $folders[] = [
                'folder' => $folder,
                'path' => $path,
            ];
            $folders = [...$folders, ...$this->flattenFolderTree($node['children'], $path)];
        }

        return $folders;
    }
};
?>

<div>
    <div class="hidden justify-items-center gap-1 in-data-flux-sidebar-collapsed-desktop:grid">
        <flux:tooltip content="Notes" position="right">
            <a href="{{ route('notes.index') }}" wire:navigate aria-label="Notes"
                class="flex size-8 items-center justify-center rounded-sm text-zinc-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <flux:icon.document-text class="size-4" />
            </a>
        </flux:tooltip>

        <flux:tooltip content="New note folder" position="right">
            <button type="button" wire:click="openCreateFolder"
                class="flex size-8 items-center justify-center rounded-sm text-zinc-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <flux:icon.plus class="size-4" />
            </button>
        </flux:tooltip>

        @foreach ($this->compactFolders as $item)
            <flux:tooltip :content="$item['path']" position="right">
                <a href="{{ route('notes.index', ['folder' => $item['folder']->id]) }}" wire:navigate
                    aria-label="{{ $item['path'] }}"
                    class="flex size-8 items-center justify-center rounded-sm text-zinc-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-800">
                    <flux:icon.folder class="size-4" />
                </a>
            </flux:tooltip>
        @endforeach

        <flux:tooltip content="Trash" position="right">
            <button type="button" wire:click="$dispatch('open-notes-trash')" aria-label="Trash"
                class="flex size-8 items-center justify-center rounded-sm text-zinc-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <flux:icon.trash class="size-4" />
            </button>
        </flux:tooltip>
    </div>

    <div class="grid group/note-folder-group in-data-flux-sidebar-collapsed-desktop:hidden">
        <div class="space-y-1">
            <x-ui.branched-navmenu label="Folders" sort="moveFolder" href-label="Notes workspace"
                sort-group="note-folders-root" :branch-count="count($this->folderTree)">
                <x-slot:icon>
                    <flux:icon name="folder" />
                </x-slot:icon>
                <x-slot:action>
                    <flux:button wire:click="openCreateFolder" icon="plus" variant="ghost" size="xs"
                        aria-label="New note folder" title="New note folder" />
                </x-slot:action>

                @forelse ($this->folderTree as $node)
                    @include('notes::components.sidebar.folder-node', [
                        'node' => $node,
                        'activeFolderId' => $activeFolderId,
                        'expandedFolderIds' => $this->expandedFolderIds,
                    ])
                @empty
                    <li class="list-none px-2 py-2 text-sm text-zinc-500 dark:text-zinc-400">
                        No folders yet.
                        <button type="button" wire:click="openCreateFolder"
                            class="font-medium text-accent hover:underline">
                            Add one
                        </button>
                    </li>
                @endforelse
            </x-ui.branched-navmenu>

            {{-- <button type="button" wire:click="$dispatch('open-notes-trash')"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm font-medium text-zinc-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-800">
                <flux:icon.trash class="size-4 shrink-0" />
                <span class="truncate">Trash</span>
            </button> --}}
        </div>
    </div>

    <flux:modal wire:model="showFolderModal" class="md:w-96">
        <form wire:submit="saveFolder" class="space-y-6">
            <flux:heading size="lg">
                {{ $editingFolderId === null ? 'Create folder' : 'Rename folder' }}
            </flux:heading>
            <flux:field>
                <flux:label>Folder name</flux:label>
                <flux:input wire:model="folderName" maxlength="100" />
                <flux:error name="folderName" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="closeFolderModal" variant="subtle">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save folder</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
