<?php

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    /** @var list<int|string> */
    public array $selectedFolders = [];

    /** @var list<int|string> */
    public array $selectedNotes = [];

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
        return auth()->user()->noteFolders()
            ->onlyTrashed()
            ->whereDoesntHave('parentFolder', fn (Builder $query) => $query->onlyTrashed())
            ->orderByDesc('deleted_at')
            ->get();
    }

    /** @return Collection<int, Note> */
    #[Computed]
    public function trashedNotes(): Collection
    {
        return auth()->user()->notes()
            ->onlyTrashed()
            ->with('folder')
            ->orderByDesc('deleted_at')
            ->get();
    }

    public function restoreFolders(): void
    {
        $folders = auth()->user()->noteFolders()
            ->onlyTrashed()
            ->whereDoesntHave('parentFolder', fn (Builder $query) => $query->onlyTrashed())
            ->whereKey($this->selectedFolders)
            ->get();

        DB::transaction(function () use ($folders): void {
            $folders->each(fn (NoteFolder $folder) => $this->restoreFolderAndAncestors($folder));
        });

        $this->reset('selectedFolders');
        unset($this->trashedFolders, $this->trashedNotes);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteFoldersForever(): void
    {
        $folders = auth()->user()->noteFolders()
            ->onlyTrashed()
            ->whereDoesntHave('parentFolder', fn (Builder $query) => $query->onlyTrashed())
            ->whereKey($this->selectedFolders)
            ->get();

        DB::transaction(fn () => $folders->each(fn (NoteFolder $folder) => $folder->forceDelete()));

        $this->reset('selectedFolders');
        unset($this->trashedFolders, $this->trashedNotes);
    }

    public function restoreNotes(): void
    {
        $notes = auth()->user()->notes()
            ->onlyTrashed()
            ->with('folder')
            ->whereKey($this->selectedNotes)
            ->get();

        DB::transaction(function () use ($notes): void {
            foreach ($notes as $note) {
                if ($note->folder?->trashed()) {
                    $this->restoreFolderAndAncestors($note->folder);

                    continue;
                }

                $note->restore();
            }
        });

        $this->reset('selectedNotes');
        unset($this->trashedFolders, $this->trashedNotes);
        $this->dispatch('notes-folders-updated');
    }

    public function deleteNotesForever(): void
    {
        $notes = auth()->user()->notes()
            ->onlyTrashed()
            ->whereKey($this->selectedNotes)
            ->get();

        DB::transaction(fn () => $notes->each(fn (Note $note) => $note->forceDelete()));

        $this->reset('selectedNotes');
        unset($this->trashedNotes);
    }

    private function restoreFolderAndAncestors(NoteFolder $folder): void
    {
        while ($folder->parentFolder?->trashed()) {
            $folder = $folder->parentFolder;
        }

        $folder->restore();
    }
};
?>

<div>
    <flux:modal name="notes-trash" class="md:w-140" scroll="body">
        <div class="space-y-6">
            <flux:heading size="lg">Notes trash</flux:heading>

            <section class="space-y-3">
                <flux:heading size="sm">Folders</flux:heading>
                @if ($this->trashedFolders->isEmpty())
                    <x-ui.empty-state icon="trash" heading="No deleted folders"
                        description="Deleted folders and their contents will appear here." />
                @else
                    <flux:checkbox.group variant="cards" wire:model.live="selectedFolders"
                        class="flex-col text-zinc-600!">
                        <flux:checkbox.all label="Select all folders" />
                        @foreach ($this->trashedFolders as $folder)
                            <flux:checkbox wire:key="trashed-folder-{{ $folder->id }}" :value="$folder->id"
                                :label="$folder->name.' — deleted '.$folder->deleted_at->diffForHumans().' (includes nested folders and notes)'" />
                        @endforeach
                    </flux:checkbox.group>
                @endif
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:button :disabled="$selectedFolders === []" wire:click="deleteFoldersForever"
                        wire:confirm="Permanently delete the selected folders, nested folders, and their notes? This cannot be undone."
                        variant="danger">
                        Delete
                    </flux:button>
                    <flux:button :disabled="$selectedFolders === []" wire:click="restoreFolders" variant="primary">
                        Restore
                    </flux:button>
                </div>
            </section>

            <section class="space-y-3">
                <flux:heading size="sm">Notes</flux:heading>
                @if ($this->trashedNotes->isEmpty())
                    <x-ui.empty-state icon="trash" heading="No deleted notes"
                        description="Deleted notes will appear here." />
                @else
                    <flux:checkbox.group variant="cards" wire:model.live="selectedNotes"
                        class="flex-col text-zinc-600!">
                        <flux:checkbox.all label="Select all notes" />
                        @foreach ($this->trashedNotes as $note)
                            <flux:checkbox wire:key="trashed-note-{{ $note->id }}" :value="$note->id"
                                :label="$note->title.($note->folder ? ' — '.$note->folder->name : '').' — deleted '.$note->deleted_at->diffForHumans()" />
                        @endforeach
                    </flux:checkbox.group>
                @endif
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:button :disabled="$selectedNotes === []" wire:click="deleteNotesForever"
                        wire:confirm="Permanently delete the selected notes? This cannot be undone." variant="danger">
                        Delete
                    </flux:button>
                    <flux:button :disabled="$selectedNotes === []" wire:click="restoreNotes" variant="primary">
                        Restore
                    </flux:button>
                </div>
            </section>

            <div class="flex justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost">Close</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>