<?php

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use App\Modules\Notes\Actions\Note\ForceDeleteNotes;
use App\Modules\Notes\Actions\Note\RestoreNotes;
use App\Modules\Notes\Actions\NoteFolder\ForceDeleteNoteFolders;
use App\Modules\Notes\Actions\NoteFolder\RestoreNoteFolders;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    /** @var list<int|string> */
    public array $selectedFolders = [];

    /** @var list<int|string> */
    public array $selectedNotes = [];

    public string $trashView = 'notes';

    #[On('open-notes-trash')]
    public function open(): void
    {
        $this->reset('selectedFolders', 'selectedNotes');
        unset($this->trashedFolders, $this->trashedNotes);

        \Flux\Flux::modal('notes-trash')->show();
    }

    /** @return Collection<int, NoteFolder> */
    #[Computed]
    public function trashedFolders(): Collection
    {
        return auth()->user()->noteFolders()->trashedRoots()->orderByDesc('deleted_at')->get();
    }

    /** @return Collection<int, Note> */
    #[Computed]
    public function trashedNotes(): Collection
    {
        return auth()->user()->notes()->onlyTrashed()->with('folder')->orderByDesc('deleted_at')->get();
    }

    public function restoreFolders(RestoreNoteFolders $action): void
    {
        $this->restoreFolderSelection($action);
    }

    public function forceDeleteFolders(ForceDeleteNoteFolders $action): void
    {
        $this->forceDeleteFolderSelection($action);
    }

    public function restoreNotes(RestoreNotes $action): void
    {
        $this->restoreNoteSelection($action);
    }

    public function forceDeleteNotes(ForceDeleteNotes $action): void
    {
        $this->forceDeleteNoteSelection($action);
    }

    public function restoreSelected(RestoreNoteFolders $restoreFolders, RestoreNotes $restoreNotes): void
    {
        $this->trashView === 'folders'
            ? $this->restoreFolderSelection($restoreFolders)
            : $this->restoreNoteSelection($restoreNotes);
    }

    public function forceDeleteSelected(
        ForceDeleteNoteFolders $forceDeleteFolders,
        ForceDeleteNotes $forceDeleteNotes,
    ): void
    {
        $this->trashView === 'folders'
            ? $this->forceDeleteFolderSelection($forceDeleteFolders)
            : $this->forceDeleteNoteSelection($forceDeleteNotes);
    }

    private function restoreFolderSelection(RestoreNoteFolders $action): void
    {
        $action->handle(auth()->user(), $this->selectedFolders);
        $this->reset('selectedFolders');
        unset($this->trashedFolders, $this->trashedNotes);
        $this->dispatch('notes-folders-updated');
    }

    private function forceDeleteFolderSelection(ForceDeleteNoteFolders $action): void
    {
        $action->handle(auth()->user(), $this->selectedFolders);
        $this->reset('selectedFolders');
        unset($this->trashedFolders, $this->trashedNotes);
    }

    private function restoreNoteSelection(RestoreNotes $action): void
    {
        $action->handle(auth()->user(), $this->selectedNotes);
        $this->reset('selectedNotes');
        unset($this->trashedFolders, $this->trashedNotes);
        $this->dispatch('notes-folders-updated');
    }

    private function forceDeleteNoteSelection(ForceDeleteNotes $action): void
    {
        $action->handle(auth()->user(), $this->selectedNotes);
        $this->reset('selectedNotes');
        unset($this->trashedNotes);
    }
};
?>

<div>
    <flux:modal name="notes-trash" class="md:w-140" scroll="body">
        <div class="space-y-6">
            <flux:heading size="lg">Notes trash</flux:heading>

            {{-- No .live: $wire.trashView updates instantly on the client, no server round trip --}}
            <flux:radio.group wire:model="trashView" variant="segmented">
                <flux:radio value="notes" label="Notes" icon="document-text" />
                <flux:radio value="folders" label="Folders" icon="folder" />
            </flux:radio.group>

            <div class="grid">
                {{-- Folders --}}
                <section
                    class="col-start-1 row-start-1 space-y-3 transition-opacity duration-150"
                    :class="$wire.trashView === 'folders' ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                    :inert="$wire.trashView !== 'folders'"
                    :aria-hidden="$wire.trashView !== 'folders'"
                >
                    <flux:heading size="sm">Folders</flux:heading>
                    @if ($this->trashedFolders->isEmpty())
                        <x-ui.empty-state
                            icon="trash"
                            heading="No deleted folders"
                            description="Deleted folders and their contents will appear here."
                        />
                    @else
                        <flux:checkbox.group
                            variant="cards"
                            wire:model.live="selectedFolders"
                            class="flex-col text-zinc-600!"
                        >
                            <flux:checkbox.all label="Select all folders" />
                            @foreach ($this->trashedFolders as $folder)
                                <flux:checkbox
                                    wire:key="trashed-folder-{{ $folder->id }}"
                                    :value="$folder->id"
                                    :label="$folder->name .
                                        ' — deleted ' .
                                        $folder->deleted_at->diffForHumans() .
                                        ' (includes nested folders and notes)'"
                                />
                            @endforeach
                        </flux:checkbox.group>
                    @endif
                </section>

                {{-- Notes --}}
                <section
                    class="col-start-1 row-start-1 space-y-3 transition-opacity duration-150"
                    :class="$wire.trashView === 'notes' ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                    :inert="$wire.trashView !== 'notes'"
                    :aria-hidden="$wire.trashView !== 'notes'"
                >
                    <flux:heading size="sm">Notes</flux:heading>
                    @if ($this->trashedNotes->isEmpty())
                        <x-ui.empty-state
                            icon="trash"
                            heading="No deleted notes"
                            description="Deleted notes will appear here."
                        />
                    @else
                        <flux:checkbox.group
                            variant="cards"
                            wire:model.live="selectedNotes"
                            class="flex-col text-zinc-600!"
                        >
                            <flux:checkbox.all label="Select all notes" />
                            @foreach ($this->trashedNotes as $note)
                                <flux:checkbox
                                    wire:key="trashed-note-{{ $note->id }}"
                                    :value="$note->id"
                                    :label="$note->title .
                                        ($note->folder ? ' — ' . $note->folder->name : '') .
                                        ' — deleted ' .
                                        $note->deleted_at->diffForHumans()"
                                />
                            @endforeach
                        </flux:checkbox.group>
                    @endif
                </section>
            </div>

            <div class="flex w-full items-center">
                <flux:modal.close>
                    <flux:button variant="ghost">Close</flux:button>
                </flux:modal.close>

                <div
                    x-data="{
                        get isFolders() {
                            return this.$wire.trashView === 'folders';
                        },
                        get selectedCount() {
                            return (this.isFolders ? this.$wire.selectedFolders : this.$wire.selectedNotes).length;
                        },
                        get confirmMessage() {
                            return this.isFolders
                                ? 'Permanently delete the selected folders, nested folders, and their notes? This cannot be undone.'
                                : 'Permanently delete the selected notes? This cannot be undone.';
                        },
                    }"
                    class="flex gap-2"
                >
                    <flux:spacer />
                    <flux:button
                        variant="danger"
                        x-bind:disabled="selectedCount === 0"
                        x-on:click="if (confirm(confirmMessage)) $wire.forceDeleteSelected();"
                    >
                        Delete
                    </flux:button>
                    <flux:button
                        variant="primary"
                        x-bind:disabled="selectedCount === 0"
                        x-on:click="$wire.restoreSelected()"
                    >
                        Restore
                    </flux:button>
                </div>
            </div>
        </div>
    </flux:modal>
</div>
