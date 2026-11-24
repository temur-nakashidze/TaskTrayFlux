<?php

use App\Modules\Notes\Actions\NoteFolder\BuildNoteFolderTree;
use App\Modules\Notes\Actions\NoteFolder\CreateNoteFolder;
use App\Modules\Notes\Actions\NoteFolder\DeleteNoteFolder;
use App\Modules\Notes\Actions\NoteFolder\UpdateNoteFolder;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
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
        $routeFolder = request()->route('folder');

        $noteId = match (true) {
            $routeNote instanceof Note => (int) $routeNote->getKey(),
            is_numeric($routeNote) => (int) $routeNote,
            default => null,
        };

        if ($noteId !== null) {
            $this->activeFolderId = auth()->user()->notes()->whereKey($noteId)->value('folder_id');

            return;
        }

        // Works whether the route uses model binding or a plain {folder} id
        $folderId = match (true) {
            $routeFolder instanceof NoteFolder => (int) $routeFolder->getKey(),
            is_numeric($routeFolder) => (int) $routeFolder,
            default => null,
        };

        if ($folderId !== null) {
            $this->activeFolderId = auth()->user()->noteFolders()->whereKey($folderId)->value('id');
        }
    }

    /** @return list<array{folder: NoteFolder, children: array}> */
    #[Computed]
    public function folderTree(): array
    {
        $folders = auth()->user()->noteFolders()->withCount('notes')->ordered()->get();

        return app(BuildNoteFolderTree::class)->handle($folders);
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

    public function saveFolder(CreateNoteFolder $createFolder, UpdateNoteFolder $updateFolder): void
    {
        $this->folderName = trim($this->folderName);
        $validated = $this->validate([
            'folderName' => ['required', 'string', 'max:100'],
        ]);
        $name = $validated['folderName'];

        if ($this->editingFolderId !== null) {
            $updateFolder->handle(auth()->user(), $this->editingFolderId, $name);
        } else {
            $createFolder->handle(auth()->user(), $name, $this->parentFolderId);
        }

        $this->closeFolderModal();
        unset($this->folderTree);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteFolder(DeleteNoteFolder $action, int $folderId): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);
        $activeFolder = $this->activeFolderId === null ? null : auth()->user()->noteFolders()->find($this->activeFolderId);

        while ($activeFolder !== null && $activeFolder->id !== $folder->id) {
            $activeFolder = $activeFolder->parentFolder;
        }

        $action->handle($folder);

        if ($activeFolder !== null) {
            $this->redirectRoute('notes.index', navigate: true);
        }

        unset($this->folderTree, $this->expandedFolderIds);
        $this->dispatch('notes-folders-updated');
    }

    public function moveFolder(int $folderId, int $position): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);

        $folder->moveToPosition($position);

        unset($this->folderTree);
        $this->dispatch('notes-folders-updated');
    }

    #[On('notes-folders-updated')]
    public function refreshFolders(): void
    {
        unset($this->folderTree, $this->expandedFolderIds);
    }

    public function closeFolderModal(): void
    {
        $this->showFolderModal = false;
        $this->reset('editingFolderId', 'parentFolderId', 'folderName');
    }
};
?>

<div>
    <div class="group/note-folder-group grid">
        <div class="space-y-1">
            <x-ui.branched-navmenu
                label="Folders"
                sort="moveFolder"
                href-label="Notes workspace"
                sort-group="note-folders-root"
                :branch-count="count($this->folderTree)"
            >
                <x-slot:icon>
                    <flux:icon name="folders-ph" variant="duotone" />
                </x-slot:icon>
                <x-slot:action>
                    <flux:button
                        wire:click="openCreateFolder"
                        icon="plus"
                        variant="ghost"
                        size="xs"
                        aria-label="New note folder"
                        title="New note folder"
                    />
                </x-slot:action>

                @forelse ($this->folderTree as $node)
                    @include('notes::components.sidebar.folder-node', [
                        'node' => $node,
                        'activeFolderId' => $activeFolderId,
                        'expandedFolderIds' => $this->expandedFolderIds,
                    ])
                @empty
                    <li class="collapsed:hidden list-none px-2 py-2 text-sm text-zinc-500 dark:text-zinc-400">
                        No folders yet.
                        <button
                            type="button"
                            wire:click="openCreateFolder"
                            class="text-accent font-medium hover:underline"
                        >
                            Add one
                        </button>
                    </li>
                @endforelse
            </x-ui.branched-navmenu>
        </div>
    </div>

    <flux:modal wire:model="showFolderModal" class="md:w-96">
        <form wire:submit="saveFolder" class="space-y-6">
            <flux:heading size="lg"> {{ $editingFolderId === null ? 'Create folder' : 'Rename folder' }} </flux:heading>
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
