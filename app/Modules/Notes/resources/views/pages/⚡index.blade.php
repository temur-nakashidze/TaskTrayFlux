<?php

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url(as: 'folder')]
    public ?int $folderId = null;

    public bool $showFolderModal = false;

    public ?int $editingFolderId = null;

    public ?int $parentFolderId = null;

    public string $folderName = '';

    #[Computed]
    public function currentFolder(): ?NoteFolder
    {
        if ($this->folderId === null) {
            return null;
        }

        return auth()->user()->noteFolders()->findOrFail($this->folderId);
    }

    /** @return Collection<int, NoteFolder> */
    #[Computed]
    public function folders(): Collection
    {
        return auth()
            ->user()
            ->noteFolders()
            ->where('parent_folder_id', $this->folderId)
            ->withCount(['notes', 'children'])
            ->ordered()
            ->get();
    }

    /** @return Collection<int, Note> */
    #[Computed]
    public function notes(): Collection
    {
        return auth()->user()->notes()->where('folder_id', $this->folderId)->orderByDesc('updated_at')->get();
    }

    /** @return list<NoteFolder> */
    #[Computed]
    public function breadcrumbs(): array
    {
        $folder = $this->currentFolder();
        $breadcrumbs = [];

        while ($folder !== null) {
            array_unshift($breadcrumbs, $folder);
            $folder = $folder->parentFolder;
        }

        return $breadcrumbs;
    }

    public function openFolderModal(?int $folderId = null, ?int $parentFolderId = null): void
    {
        $this->resetValidation();
        $this->editingFolderId = $folderId;
        $this->parentFolderId = $folderId === null ? $parentFolderId ?? $this->folderId : null;
        $this->folderName = $folderId === null ? '' : auth()->user()->noteFolders()->findOrFail($folderId)->name;
        $this->showFolderModal = true;
    }

    public function saveFolder(): void
    {
        $validated = $this->validate([
            'folderName' => ['required', 'string', 'max:100'],
        ]);

        if ($this->editingFolderId !== null) {
            $folder = auth()->user()->noteFolders()->findOrFail($this->editingFolderId);
            $folder->update(['name' => $validated['folderName']]);
        } else {
            if ($this->parentFolderId !== null) {
                auth()->user()->noteFolders()->findOrFail($this->parentFolderId);
            }

            auth()
                ->user()
                ->noteFolders()
                ->create([
                    'parent_folder_id' => $this->parentFolderId,
                    'name' => $validated['folderName'],
                ]);
        }

        $this->showFolderModal = false;
        $this->reset('editingFolderId', 'parentFolderId', 'folderName');
        unset($this->folders);
    }

    public function deleteFolder(int $folderId): void
    {
        $folder = auth()->user()->noteFolders()->findOrFail($folderId);
        $parentId = $folder->parent_folder_id;

        DB::transaction(fn () => $folder->delete());

        if ($this->folderId === $folderId) {
            $parameters = $parentId === null ? [] : ['folder' => $parentId];

            $this->redirectRoute('notes.index', $parameters, navigate: true);
        }

        unset($this->folders);
    }

    public function deleteNote(int $noteId): void
    {
        $note = auth()->user()->notes()->findOrFail($noteId);

        DB::transaction(fn () => $note->delete());

        unset($this->notes);
    }

    public function moveFolder(int $folderId, int $position): void
    {
        auth()->user()->noteFolders()->where('parent_folder_id', $this->folderId)->findOrFail($folderId)->moveToPosition($position);
    }

    #[\Livewire\Attributes\On('notes-folders-updated')]
    public function refreshFolders(): void
    {
        unset($this->folders, $this->currentFolder, $this->breadcrumbs);
    }
};
?>

@php($currentFolder = $this->currentFolder)

<div class="space-y-6 p-6">
    <div class="h-full">
        dsssssssss
        dsaaaaaaaa
    </div>
    <x-notes::page-header>
        <div class="flex w-full flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('notes.index')" wire:navigate>Notes</flux:breadcrumbs.item>
                    @foreach ($this->breadcrumbs as $breadcrumb)
                        <flux:breadcrumbs.item :href="route('notes.index', ['folder' => $breadcrumb->id])" wire:navigate
                            wire:key="note-folder-crumb-{{ $breadcrumb->id }}">
                            {{ $breadcrumb->name }}
                        </flux:breadcrumbs.item>
                    @endforeach
                </flux:breadcrumbs>
                <flux:heading size="xl">{{ $currentFolder?->name ?? 'Notes' }}</flux:heading>
                <flux:text>Keep your notes organized and searchable by folder.</flux:text>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('notes.create', $folderId === null ? [] : ['folder' => $folderId])" wire:navigate icon="plus" variant="primary">
                    New note
                </flux:button>
                <flux:button wire:click="openFolderModal" icon="folder-plus">
                    New folder
                </flux:button>
                @if ($currentFolder)
                    <flux:button wire:click="openFolderModal({{ $currentFolder->id }})" icon="pencil-square"
                        variant="subtle">
                        Rename folder
                    </flux:button>
                    <flux:button wire:click="deleteFolder({{ $currentFolder->id }})"
                        wire:confirm="Move this folder, its nested folders, and its notes to trash?" icon="trash"
                        variant="subtle">
                        Delete folder
                    </flux:button>
                @endif
                <flux:button wire:click="$dispatch('open-notes-trash')" icon="trash" variant="subtle">
                    Trash
                </flux:button>
            </div>
        </div>
    </x-notes::page-header>

    <section class="px-8 py-6">
        @if ($this->folders->isNotEmpty())
            <div class="mb-4 flex items-start gap-2">
                <flux:heading class="font-display! font-semibold" variant="muted" size="lg">Folders</flux:heading>
                <flux:spacer />
                <flux:button wire:click="openFolderModal" icon="plus" size="sm" variant="filled-bordered">
                    Add folder
                </flux:button>
            </div>
        @endif

        <x-ui.pan-board name="note-folders" wire:sort="moveFolder" wire:sort:config="{ forceFallback: true }"
            wire:transition wire:sort:group="note-folders-{{ $folderId ?? 'root' }}" class="w-full pb-2">
            @forelse ($this->folders as $folder)
                <x-ui.context-menu wire:key="note-folder-{{ $folder->id }}" wire:sort:item="{{ $folder->id }}"
                    class="max-w-84 w-full">
                    <flux:card
                        class="group/note-folder relative max-h-full shrink-0 rounded-md! bg-white/30 transition-colors hover:border-accent/30 hover:shadow-none dark:bg-zinc-800/30"
                        :highlight="true" variant="soft" body="semeless" size="sm">
                        <a href="{{ route('notes.index', ['folder' => $folder->id]) }}" wire:navigate
                            class="absolute inset-0 rounded-[inherit] focus-visible:outline-2 focus-visible:outline-accent"
                            aria-label="Open {{ $folder->name }}"></a>
                        <flux:card.header class="shrink-0">
                            <div class="flex min-w-0 items-center gap-2">
                                <x-ui.handle parent="note-folder" />
                                <flux:icon.folder class="size-5 shrink-0 text-zinc-500" />
                                <flux:heading size="sm" class="truncate font-display! font-medium">
                                    {{ $folder->name }}
                                </flux:heading>
                            </div>
                        </flux:card.header>
                        <flux:card.body class="py-0">
                            <flux:text size="sm">
                                {{ $folder->notes_count }}
                                {{ \Illuminate\Support\Str::plural('note', $folder->notes_count) }}
                            </flux:text>
                        </flux:card.body>
                        <flux:card.footer>
                            <div class="flex items-center gap-2 text-sm text-zinc-500">
                                <flux:icon.folder class="size-4" />
                                {{ $folder->children_count }}
                                {{ \Illuminate\Support\Str::plural('subfolder', $folder->children_count) }}
                            </div>
                        </flux:card.footer>
                    </flux:card>
                    <x-slot:menu>
                        <x-ui.context-menu.item icon="folder-plus"
                            wire:click="openFolderModal(null, {{ $folder->id }})">
                            New subfolder
                        </x-ui.context-menu.item>
                        <x-ui.context-menu.item icon="pencil" wire:click="openFolderModal({{ $folder->id }})">
                            Rename
                        </x-ui.context-menu.item>
                        <x-ui.context-menu.item icon="trash" danger wire:click="deleteFolder({{ $folder->id }})"
                            wire:confirm="Move this folder, its nested folders, and its notes to trash?">
                            Delete
                        </x-ui.context-menu.item>
                    </x-slot:menu>
                </x-ui.context-menu>
            @empty
                <x-ui.empty-state icon="folder" heading="No folders yet"
                    description="Create a folder to organize notes and subfolders.">
                    <x-slot:action>
                        <flux:button wire:click="openFolderModal" icon="plus" size="sm" variant="filled">
                            Add first folder
                        </flux:button>
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </x-ui.pan-board>
    </section>

    <section class="space-y-3 px-8">
        <flux:heading size="lg">Notes</flux:heading>
        @forelse ($this->notes as $note)
            <article wire:key="note-{{ $note->id }}"
                class="flex items-start justify-between gap-4 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <a href="{{ route('notes.show', $note) }}" wire:navigate class="min-w-0 flex-1 space-y-1">
                    <flux:heading size="sm" class="truncate">{{ $note->title }}</flux:heading>
                    <flux:text class="line-clamp-2">{{ Str::limit($note->body ?? '', 180) }}</flux:text>
                    <flux:text size="sm">{{ $note->updated_at->diffForHumans() }}</flux:text>
                </a>
                <div class="flex shrink-0 gap-1">
                    <flux:button :href="route('notes.edit', $note)" wire:navigate icon="pencil-square" variant="ghost" size="sm"
                        aria-label="Edit {{ $note->title }}" />
                    <flux:button wire:click="deleteNote({{ $note->id }})" wire:confirm="Move this note to trash?"
                        icon="trash" variant="ghost" size="sm" aria-label="Delete {{ $note->title }}" />
                </div>
            </article>
        @empty
            @if ($this->folders->isEmpty())
                <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                    <flux:text>No notes here yet.</flux:text>
                    <flux:button :href="route('notes.create', $folderId === null ? [] : ['folder' => $folderId])" wire:navigate variant="subtle" class="mt-3">
                        Create a note
                    </flux:button>
                </div>
            @endif
        @endforelse
    </section>

    <flux:modal wire:model="showFolderModal" class="md:w-96">
        <form wire:submit="saveFolder" class="space-y-6">
            <flux:heading size="lg">{{ $editingFolderId === null ? 'Create folder' : 'Rename folder' }}
            </flux:heading>
            <flux:field>
                <flux:label>Folder name</flux:label>
                <flux:input wire:model="folderName" maxlength="100" />
                <flux:error name="folderName" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showFolderModal', false)" variant="subtle">
                    Cancel
                </flux:button>
                <flux:button type="submit" variant="primary">Save folder</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
