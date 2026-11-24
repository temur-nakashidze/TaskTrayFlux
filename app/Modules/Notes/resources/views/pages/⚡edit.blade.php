<?php

use App\Modules\Notes\Actions\Note\SaveNote;
use App\Modules\Notes\Actions\NoteFolder\BuildNoteFolderTree;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use App\Modules\Shared\Tagging\Actions\GetTagOptions;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $noteId = null;

    #[Url(as: 'folder')]
    public ?string $folderId = null;

    public string $title = '';

    public string $body = '';

    public array $tagIds = [];

    #[Computed]
    public function selectedFolder(): ?NoteFolder
    {
        if ($this->folderId === null) {
            return null;
        }

        return auth()->user()->noteFolders()->whereKey($this->folderId)->first();
    }

    public function mount(?Note $note = null): void
    {
        if ($note !== null) {
            $note = auth()->user()->notes()->whereKey($note->getKey())->firstOrFail();
            $this->noteId = $note->id;
            $this->title = $note->title;
            $this->body = $note->body ?? '';
            $this->folderId = $note->folder_id === null ? null : (string) $note->folder_id;
            $this->tagIds = $note->tags()->pluck('tags.id')->all();
        } elseif ($this->folderId !== null) {
            auth()->user()->noteFolders()->findOrFail($this->folderId);
        }
    }

    /** @return list<array{id: int, label: string}> */
    #[Computed]
    public function folderOptions(): array
    {
        $folders = auth()->user()->noteFolders()
            ->orderBy('name')
            ->get();

        return $this->buildFolderOptions(app(BuildNoteFolderTree::class)->handle($folders));
    }

    public function save(SaveNote $action): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'tagIds' => ['array'],
            'tagIds.*' => [
                'integer',
                Rule::exists('tags', 'id')->where(fn (Builder $query) => $query
                    ->where('user_id', auth()->id())
                    ->where('module', 'notes')
                    ->whereNull('deleted_at')),
            ],
            'folderId' => [
                'nullable',
                'integer',
                Rule::exists('note_folders', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('user_id', auth()->id())
                        ->whereNull('deleted_at')),
            ],
        ]);

        $note = $action->handle(
            auth()->user(),
            $this->noteId,
            $validated['title'],
            $validated['body'] ?? '',
            $validated['folderId'] ?? null,
            $validated['tagIds'] ?? [],
        );

        $this->dispatch('note-saved');
        $this->redirectRoute('notes.show', $note, navigate: true);
    }

    /** @return list<array{id: int, name: string, tint: string, chip: string}> */
    #[Computed]
    public function tagOptions(): array
    {
        return app(GetTagOptions::class)->handle(auth()->user(), 'notes');
    }

    #[On('tags-updated')]
    public function refreshTagOptions(): void
    {
        unset($this->tagOptions);
    }

    /**
     * @param  list<array{folder: NoteFolder, children: array}>  $nodes
     * @return list<array{id: int, label: string}>
     */
    private function buildFolderOptions(array $nodes, int $depth = 0): array
    {
        $options = [];

        foreach ($nodes as $node) {
            $folder = $node['folder'];
            $options[] = [
                'id' => $folder->id,
                'label' => str_repeat('— ', $depth).$folder->name,
            ];
            array_push($options, ...$this->buildFolderOptions($node['children'], $depth + 1));
        }

        return $options;
    }
};
?>

<div class="space-y-6 p-6">
    <x-notes::page-header>
        <div class="min-w-0 space-y-2">
            <flux:breadcrumbs>
                <flux:breadcrumbs.item :href="route('notes.index')" wire:navigate>Notes</flux:breadcrumbs.item>
                @if ($folderId !== null)
                    <flux:breadcrumbs.item :href="route('notes.index', ['folder' => $folderId])" wire:navigate>
                        {{ $this->selectedFolder?->name }}
                    </flux:breadcrumbs.item>
                @endif
                <flux:breadcrumbs.item>{{ $noteId === null ? 'New note' : 'Edit note' }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
            <flux:heading size="xl">{{ $noteId === null ? 'New note' : 'Edit note' }}</flux:heading>
        </div>
    </x-notes::page-header>

    <div class="mx-auto w-full max-w-4xl space-y-6">
        <flux:field>
            <flux:label>Title</flux:label>
            <flux:input wire:model="title" maxlength="255" autofocus />
            <flux:error name="title" />
        </flux:field>

        <flux:field>
            <flux:label>Folder</flux:label>
            <flux:select wire:model="folderId">
                <option value="">Unfiled</option>
                @foreach ($this->folderOptions as $option)
                    <option wire:key="note-folder-option-{{ $option['id'] }}" value="{{ $option['id'] }}">
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </flux:select>
            <flux:error name="folderId" />
        </flux:field>

        <x-tagging::ui.picker :tags="$this->tagOptions" :selected="$tagIds" />

        <x-notes::markdown-editor model="body" :value="$body" />
        <flux:error name="body" />

        <div class="flex justify-end gap-2">
            <flux:button
                :href="route('notes.index', $folderId === null ? [] : ['folder' => $folderId])"
                wire:navigate
                variant="subtle"
            >
                Cancel
            </flux:button>
            <flux:button wire:click="save" variant="primary">Save note</flux:button>
        </div>
    </div>
</div>
