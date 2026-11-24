<?php

use App\Modules\Notes\Actions\Note\DeleteNote;
use App\Modules\Notes\Models\Note;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Note $note;

    public function mount(Note $note): void
    {
        $this->note = auth()->user()->notes()->whereKey($note->getKey())->firstOrFail();
    }

    public function delete(DeleteNote $action): void
    {
        $note = auth()->user()->notes()->whereKey($this->note->getKey())->firstOrFail();
        $action->handle($note);

        $this->redirectRoute('notes.index', navigate: true);
    }
};
?>

<div class="space-y-6 p-6">
    <x-notes::page-header>
        <div class="flex w-full flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 space-y-2">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('notes.index')" wire:navigate>Notes</flux:breadcrumbs.item>
                    @if ($note->folder)
                        <flux:breadcrumbs.item
                            :href="route('notes.index', ['folder' => $note->folder->id])"
                            wire:navigate
                        >
                            {{ $note->folder->name }}
                        </flux:breadcrumbs.item>
                    @endif
                    <flux:breadcrumbs.item>{{ $note->title }}</flux:breadcrumbs.item>
                </flux:breadcrumbs>
                <flux:heading size="xl">{{ $note->title }}</flux:heading>
                <flux:text>Updated {{ $note->updated_at->diffForHumans() }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:button :href="route('notes.edit', $note)" wire:navigate icon="pencil-square" variant="primary">
                    Edit
                </flux:button>
                <flux:button wire:click="delete" wire:confirm="Move this note to trash?" icon="trash" variant="subtle">
                    Delete
                </flux:button>
            </div>
        </div>
    </x-notes::page-header>

    <div class="mx-auto w-full max-w-4xl">
        <x-tagging::ui.badges :tags="$note->tags" class="mb-4" />
        <x-markdown :text="$note->body ?? ''" />
    </div>

    <div class="mx-auto w-full max-w-4xl">
        <livewire:quiz::widgets.source-quizzes :source="$note" />
    </div>
</div>
