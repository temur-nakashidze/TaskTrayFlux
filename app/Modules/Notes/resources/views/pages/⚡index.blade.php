<?php

use App\Modules\Notes\Actions\Note\DeleteNote;
use App\Modules\Notes\Actions\NoteFolder\CreateNoteFolder;
use App\Modules\Notes\Actions\NoteFolder\DeleteNoteFolder;
use App\Modules\Notes\Actions\NoteFolder\UpdateNoteFolder;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public bool $showFolderModal = false;

    public ?int $editingFolderId = null;

    public ?int $parentFolderId = null;

    public string $folderName = '';

    /** Root folders only; nested folders are shown on the folder page. */
    /** @return Collection<int, NoteFolder> */
    #[Computed]
    public function folders(): Collection
    {
        return auth()
            ->user()
            ->noteFolders()
            ->whereNull('parent_folder_id')
            ->withCount(['notes', 'children'])
            ->ordered()
            ->get();
    }

    /** All notes, regardless of folder. */
    /** @return Collection<int, Note> */
    #[Computed]
    public function notes(): Collection
    {
        return auth()
            ->user()
            ->notes()
            ->with(['tags', 'folder'])
            ->latest('updated_at')
            ->get();
    }

    public function openFolderModal(?int $folderId = null, ?int $parentFolderId = null): void
    {
        if ($parentFolderId !== null) {
            auth()->user()->noteFolders()->findOrFail($parentFolderId);
        }

        $this->resetValidation();
        $this->editingFolderId = $folderId;
        $this->parentFolderId = $folderId === null ? $parentFolderId : null;
        $this->folderName = $folderId === null ? '' : auth()->user()->noteFolders()->findOrFail($folderId)->name;
        $this->showFolderModal = true;
    }

    public function saveFolder(CreateNoteFolder $createFolder, UpdateNoteFolder $updateFolder): void
    {
        $this->folderName = trim($this->folderName);
        $validated = $this->validate([
            'folderName' => ['required', 'string', 'max:100'],
        ]);

        if ($this->editingFolderId !== null) {
            $updateFolder->handle(auth()->user(), $this->editingFolderId, $validated['folderName']);
        } else {
            $createFolder->handle(auth()->user(), $validated['folderName'], $this->parentFolderId);
        }

        $this->showFolderModal = false;
        $this->reset('editingFolderId', 'parentFolderId', 'folderName');
        unset($this->folders);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteFolder(DeleteNoteFolder $action, int $folderId): void
    {
        $action->handle(auth()->user()->noteFolders()->findOrFail($folderId));

        unset($this->folders, $this->notes);
        $this->dispatch('notes-folders-updated');
    }

    public function moveFolder(int $folderId, int $position): void
    {
        auth()->user()->noteFolders()->whereNull('parent_folder_id')->findOrFail($folderId)->moveToPosition($position);

        unset($this->folders);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteNote(DeleteNote $action, int $noteId): void
    {
        $note = auth()->user()->notes()->findOrFail($noteId);
        $action->handle($note);

        unset($this->notes, $this->folders);
    }

    #[On('notes-folders-updated')]
    public function refreshFolders(): void
    {
        unset($this->folders, $this->notes);
    }
};
?>

<div class="space-y-6 p-6">
    <x-notes::page-header>
        <div class="flex w-full flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <flux:heading size="xl">Notes</flux:heading>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('notes.create')" wire:navigate icon="plus" variant="primary">
                    New note
                </flux:button>
                <flux:button wire:click="$dispatch('open-notes-trash')" icon="trash" variant="subtle">
                    Trash
                </flux:button>
            </div>
        </div>
    </x-notes::page-header>

    <section class="px-8 py-6">
        @if ($this->folders->isNotEmpty())
            <div class="mb-4 flex items-start gap-2">
                <flux:heading class="font-display! font-semibold" variant="muted" size="lg">Folders </flux:heading>
                <flux:spacer />
                <flux:button wire:click="openFolderModal" icon="plus" size="sm" variant="filled-bordered">
                    Add folder
                </flux:button>
            </div>
        @endif

        <x-ui.pan-board
            name="note-folders"
            wire:sort="moveFolder"
            wire:sort:config="{ forceFallback: true }"
            wire:transition
            wire:sort:group="note-folders-root"
            class="w-full pb-2"
        >
            @forelse ($this->folders as $folder)
                <x-ui.context-menu
                    wire:key="note-folder-{{ $folder->id }}"
                    wire:sort:item="{{ $folder->id }}"
                    class="w-full max-w-84"
                >
                    <flux:card
                        class="group/note-folder hover:border-accent/30 relative max-h-full shrink-0 rounded-md! bg-white/30 transition-colors hover:shadow-none dark:bg-zinc-800/30"
                        :highlight="true"
                        variant="soft"
                        body="semeless"
                        size="sm"
                    >
                        <a
                            href="{{ route('notes.folder', $folder) }}"
                            wire:navigate
                            class="focus-visible:outline-accent absolute inset-0 rounded-[inherit] focus-visible:outline-2"
                            aria-label="Open {{ $folder->name }}"
                        ></a>
                        <flux:card.header class="shrink-0">
                            <div class="flex min-w-0 items-center gap-2">
                                <x-ui.handle parent="note-folder" />
                                <flux:icon.folder class="size-5 shrink-0 text-zinc-500" />
                                <flux:heading size="sm" class="font-display! truncate font-medium">
                                    {{ $folder->name }}
                                </flux:heading>
                            </div>
                        </flux:card.header>
                        <flux:card.body class="py-0">
                            <flux:text size="sm">
                                {{ $folder->notes_count }} {{ \Illuminate\Support\Str::plural('note', $folder->notes_count) }}
                            </flux:text>
                        </flux:card.body>
                        <flux:card.footer>
                            <div class="flex items-center gap-2 text-sm text-zinc-500">
                                <flux:icon.folder class="size-4" />
                                {{ $folder->children_count }} {{ \Illuminate\Support\Str::plural('subfolder', $folder->children_count) }}
                            </div>
                        </flux:card.footer>
                    </flux:card>
                    <x-slot:menu>
                        <x-ui.context-menu.item
                            icon="folder-plus"
                            wire:click="openFolderModal(null, {{ $folder->id }})"
                        >
                            New subfolder
                        </x-ui.context-menu.item>
                        <x-ui.context-menu.item icon="pencil" wire:click="openFolderModal({{ $folder->id }})">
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
                    </x-slot:menu>
                </x-ui.context-menu>
            @empty
                <x-ui.empty-state
                    icon="folder"
                    heading="No folders yet"
                    description="Create a folder to organize notes and subfolders."
                >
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
        <flux:heading size="lg">All notes</flux:heading>
        @forelse ($this->notes as $note)
            <article
                wire:key="note-{{ $note->id }}"
                class="flex items-start justify-between gap-4 rounded-lg border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900"
            >
                <a href="{{ route('notes.show', $note) }}" wire:navigate class="min-w-0 flex-1 space-y-1">
                    <flux:heading size="sm" class="truncate">{{ $note->title }}</flux:heading>
                    <flux:text class="line-clamp-2">{{ Str::limit(strip_tags($note->body ?? ''), 180) }}</flux:text>
                    <x-tagging::ui.badges :tags="$note->tags" />
                    <flux:text size="sm">
                        {{ $note->folder?->name ? $note->folder->name . ' · ' : '' }}{{ $note->updated_at->diffForHumans() }}
                    </flux:text>
                </a>
                <div class="flex shrink-0 gap-1">
                    <flux:button
                        :href="route('notes.edit', $note)"
                        wire:navigate
                        icon="pencil-square"
                        variant="ghost"
                        size="sm"
                        aria-label="Edit {{ $note->title }}"
                    />
                    <flux:button
                        wire:click="deleteNote({{ $note->id }})"
                        wire:confirm="Move this note to trash?"
                        icon="trash"
                        variant="ghost"
                        size="sm"
                        aria-label="Delete {{ $note->title }}"
                    />
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                <flux:text>No notes here yet.</flux:text>
                <flux:button :href="route('notes.create')" wire:navigate variant="subtle" class="mt-3">
                    Create a note
                </flux:button>
            </div>
        @endforelse
    </section>

    <flux:modal wire:model="showFolderModal" class="md:w-96">
        <form wire:submit="saveFolder" class="space-y-6">
            <flux:heading size="lg">{{ $editingFolderId === null ? 'Create folder' : 'Rename folder' }} </flux:heading>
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
