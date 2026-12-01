<?php

use App\Modules\Notes\Actions\Note\DeleteNote;
use App\Modules\Notes\Actions\Note\SaveNote;
use App\Modules\Notes\Actions\NoteFolder\DeleteNoteFolder;
use App\Modules\Notes\Actions\NoteFolder\UpdateNoteFolder;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

new #[Layout('layouts::folder')] class extends Component
{
    #[Locked]
    public int $folderId;

    #[Locked]
    public ?int $selectedNoteId = null;

    public function mount(int|string $folder): void
    {
        // Scoped to the current user, so other users' folders are a 404
        $this->folderId = auth()->user()->noteFolders()->findOrFail($folder)->id;
    }

    #[Computed]
    public function currentFolder(): NoteFolder
    {
        return auth()->user()->noteFolders()->findOrFail($this->folderId);
    }

    /** @return Collection<int, Note> */
    #[Computed]
    public function notes(): Collection
    {
        return auth()->user()->notes()->where('folder_id', $this->folderId)->with('tags')->ordered()->get();
    }

    #[Computed]
    public function selectedNote(): ?Note
    {
        $notes = $this->notes;

        if ($this->selectedNoteId === null) {
            return $notes->first();
        }

        return $notes->firstWhere('id', $this->selectedNoteId) ?? $notes->first();
    }

    /** @return list<NoteFolder> */
    #[Computed]
    public function breadcrumbs(): array
    {
        $folder = $this->currentFolder;
        $breadcrumbs = [];

        while ($folder !== null) {
            array_unshift($breadcrumbs, $folder);
            $folder = $folder->parentFolder;
        }

        return $breadcrumbs;
    }

    public function addNote(SaveNote $action): void
    {
        $note = $action->handle(auth()->user(), null, 'Untitled', '', $this->folderId);
        $note->moveToPosition(0);

        $this->selectedNoteId = $note->id;

        unset($this->notes, $this->selectedNote);
    }

    public function selectNote(int $noteId): void
    {
        $this->selectedNoteId = $this->findNote($noteId)->id;

        unset($this->selectedNote);
    }

    public function renameNote(int $noteId, string $value): void
    {
        $title = mb_substr(trim($value), 0, 255) ?: 'Untitled';
        $note = $this->findNote($noteId);

        if ($note->title === $title) {
            return;
        }

        $note->update(['title' => $title]);

        unset($this->notes, $this->selectedNote);
    }

    public function saveNoteBody(int $noteId, string $body): void
    {
        $this->findNote($noteId)->update(['body' => $body]);

        unset($this->notes, $this->selectedNote);
    }

    #[Renderless]
    public function moveNote(int $noteId, int $position): void
    {
        $this->findNote($noteId)->moveToPosition($position);

        unset($this->notes, $this->selectedNote);
    }

    public function deleteNote(DeleteNote $action, int $noteId): void
    {
        $note = $this->findNote($noteId);
        $action->handle($note);

        if ($this->selectedNoteId === $note->id) {
            $this->selectedNoteId = null;
        }

        unset($this->notes, $this->selectedNote);
    }

    public function renameCurrentFolder(UpdateNoteFolder $action, string $value): void
    {
        $folder = $this->currentFolder;

        $validated = validator(['name' => trim($value)], ['name' => ['required', 'string', 'max:100']])->validate();

        if ($validated['name'] === $folder->name) {
            return;
        }

        $action->handle(auth()->user(), $folder->id, $validated['name']);

        unset($this->currentFolder, $this->breadcrumbs);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteFolder(DeleteNoteFolder $action): void
    {
        $folder = $this->currentFolder;
        $parentId = $folder->parent_folder_id;

        $action->handle($folder);

        // The deleted folder no longer exists, so go to its parent (or all notes)
        if ($parentId === null) {
            $this->redirectRoute('notes.index', navigate: true);
        } else {
            $this->redirectRoute('notes.folder', ['folder' => $parentId], navigate: true);
        }
    }

    #[On('notes-folders-updated')]
    public function refreshFolders(): void
    {
        unset($this->currentFolder, $this->breadcrumbs);
    }

    /** Scoped to the current user and this folder, so foreign ids are a 404. */
    private function findNote(int $noteId): Note
    {
        return auth()->user()->notes()->where('folder_id', $this->folderId)->findOrFail($noteId);
    }
};
?>

<div class="flex h-[calc(100dvh-4rem)] min-h-0 flex-col lg:h-[calc(100dvh-1rem)]">
    <div class="grid min-h-0 flex-1 grid-cols-1 grid-rows-[minmax(0,1fr)_minmax(0,1.5fr)] lg:grid-cols-[minmax(16rem,0.85fr)_minmax(0,1.8fr)] lg:grid-rows-1">
        <div class="flex min-h-0 min-w-0 flex-col overflow-y-auto overscroll-contain border-b border-zinc-900/5 lg:border-r lg:border-b-0 dark:border-zinc-50/5">
            <x-notes::folder-header>
                <div class="">
                    <x-ui.input-ghost
                        wire:key="note-folder-name-{{ $this->currentFolder->id }}"
                        :value="$this->currentFolder->name"
                        maxlength="100"
                        x-on:save="$wire.renameCurrentFolder($event.detail)"
                        class="font-display text-2xl font-semibold! text-zinc-600 dark:text-zinc-50/70"
                    />
                    {{-- <flux:breadcrumbs>
                        <flux:breadcrumbs.item :href="route('notes.index')" wire:navigate>
                            Notes
                        </flux:breadcrumbs.item>
                        @foreach ($this->breadcrumbs as $breadcrumb)
                            <flux:breadcrumbs.item :href="route('notes.folder', ['folder' => $breadcrumb->id])" wire:navigate
                                wire:key="note-folder-crumb-{{ $breadcrumb->id }}">
                                {{ $breadcrumb->name }}
                            </flux:breadcrumbs.item>
                        @endforeach
                    </flux:breadcrumbs> --}}
                </div>
                <flux:spacer />
                <div class="flex gap-2">
                    <flux:button wire:click="addNote" icon="plus" size="sm" variant="primary"> Add note </flux:button>
                    <flux:button
                        wire:click="$dispatch('open-notes-trash')"
                        size="sm"
                        icon="trash"
                        variant="filled-bordered"
                    />
                </div>
            </x-notes::folder-header>

            @if ($this->notes->isNotEmpty())
                <div
                    wire:sort="moveNote"
                    wire:sort:config="{ forceFallback: true }"
                    wire:sort:group="folder-notes-{{ $this->currentFolder->id }}"
                    class="min-h-0 flex-1 space-y-4 p-6"
                >
                    @php($selectedId = $this->selectedNote?->id)

                    @foreach ($this->notes as $note)
                        <x-ui.context-menu
                            wire:key="folder-note-{{ $note->id }}"
                            wire:sort:item="{{ $note->id }}"
                            class="w-full cursor-pointer!"
                        >
                            <flux:card
                                wire:click="selectNote({{ $note->id }})"
                                role="button"
                                tabindex="0"
                                x-on:keydown.enter.self="$wire.selectNote({{ $note->id }})"
                                aria-current="{{ $selectedId === $note->id ? 'true' : 'false' }}"
                                @class([
                                    'w-full rounded-md! transition-colors hover:border-accent/30 hover:shadow-none group-data-[open]:border-accent/30 group-data-[open]:shadow-none',
                                    'border-accent/40 bg-white/70 dark:bg-zinc-800' => $selectedId === $note->id,
                                    'bg-white/30 dark:bg-zinc-800/30' => $selectedId !== $note->id,
                                ])
                                :highlight="true"
                                variant="soft"
                                body="semeless"
                                size="sm"
                            >
                                <flux:card.header class="group/note-card">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <x-ui.handle parent="note-card" />
                                        <flux:text size="xl" class="block min-w-0 flex-1 truncate font-medium">
                                            {{ $note->title }}
                                        </flux:text>
                                    </div>
                                </flux:card.header>
                                <flux:card.body class="pt-0">
                                    <span class="line-clamp-2 block text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ $note->body ? Str::limit(strip_tags($note->body), 120) : 'No preview' }}
                                    </span>
                                </flux:card.body>
                            </flux:card>
                            <x-slot:menu>
                                <x-ui.context-menu.item
                                    variant="danger"
                                    wire:click="deleteNote({{ $note->id }})"
                                    icon="trash"
                                >
                                    Delete note
                                </x-ui.context-menu.item>
                            </x-slot:menu>
                        </x-ui.context-menu>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state
                    icon="document-text"
                    heading="No notes in this folder yet."
                    description="Add a note to start writing here."
                />
            @endif
        </div>

        <section class="min-h-0 min-w-0 overflow-y-auto overscroll-contain">
            @if ($this->selectedNote)
                @php($note = $this->selectedNote)

                <article wire:key="note-pane-{{ $note->id }}" class="flex min-h-full flex-col">
                    <x-notes::folder-header>
                        <x-ui.input-ghost
                            wire:key="note-title-{{ $note->id }}"
                            :value="$note->title"
                            maxlength="255"
                            x-on:save="$wire.renameNote({{ $note->id }}, $event.detail)"
                            class="font-display text-2xl font-semibold! text-zinc-600 dark:text-zinc-50/70"
                        />
                        <flux:spacer />
                        <livewire:quiz::widgets.source-quizzes
                            :source="$note"
                            :compact="true"
                            :key="'note-quiz-action-'.$note->id"
                        />
                    </x-notes::folder-header>

                    <x-tagging::ui.badges :tags="$note->tags" />

                    <x-inline-editor :id="$note->id" :value="$note->body ?? ''" method="saveNoteBody" />
                </article>
            @else
                <x-ui.empty-state
                    icon="document-text"
                    heading="No note selected"
                    description="Choose a note from the list or add a new one."
                />
            @endif
        </section>
    </div>
</div>
