<?php

use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Illuminate\Support\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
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
        } elseif ($this->folderId !== null) {
            auth()->user()->noteFolders()->findOrFail($this->folderId);
        }
    }

    /** @return list<array{id: int, label: string}> */
    #[Computed]
    public function folderOptions(): array
    {
        $foldersByParent = auth()->user()->noteFolders()
            ->orderBy('name')
            ->get()
            ->toBase()
            ->groupBy('parent_folder_id');

        return $this->buildFolderOptions(null, 0, $foldersByParent);
    }

    public function save(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'folderId' => [
                'nullable',
                'integer',
                Rule::exists('note_folders', 'id')
                    ->where(fn (Builder $query) => $query
                        ->where('user_id', auth()->id())
                        ->whereNull('deleted_at')),
            ],
        ]);

        $note = $this->noteId === null
            ? auth()->user()->notes()->make()
            : auth()->user()->notes()->whereKey($this->noteId)->firstOrFail();

        $note->fill([
            'title' => $validated['title'],
            'body' => $validated['body'] ?? '',
            'folder_id' => $validated['folderId'] ?? null,
        ]);
        $note->save();

        $this->dispatch('note-saved');
        $this->redirectRoute('notes.show', $note, navigate: true);
    }

    /**
     * @param  Collection<int|string, Collection<int, NoteFolder>>  $foldersByParent
     * @return list<array{id: int, label: string}>
     */
    private function buildFolderOptions(?int $parentId, int $depth, Collection $foldersByParent): array
    {
        $options = [];

        $folders = $foldersByParent->get($parentId);

        if (! $folders instanceof Collection) {
            return [];
        }

        foreach ($folders as $folder) {
            $options[] = [
                'id' => $folder->id,
                'label' => str_repeat('— ', $depth).$folder->name,
            ];
            array_push($options, ...$this->buildFolderOptions($folder->id, $depth + 1, $foldersByParent));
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

    <div wire:key="note-markdown-editor" wire:ignore
        x-data="markdownEditor('body', @js($body), 'note-saved', 'Write your note in Markdown…')"
        class="rounded-lg border border-zinc-200 bg-white transition-colors focus-within:border-zinc-400 focus-within:ring-2 focus-within:ring-accent/20 dark:border-zinc-700 dark:bg-zinc-900 dark:focus-within:border-zinc-500">
        <div
            class="sticky top-0 z-10 flex flex-wrap gap-1 rounded-t-lg border-b border-zinc-200 bg-white/90 p-1.5 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
            @php
                $tools = [
                    ['icon' => 'bold', 'command' => 'toggleBold', 'active' => 'bold', 'label' => 'Bold'],
                    ['icon' => 'italic', 'command' => 'toggleItalic', 'active' => 'italic', 'label' => 'Italic'],
                    ['icon' => 'strikethrough', 'command' => 'toggleStrike', 'active' => 'strike', 'label' => 'Strikethrough'],
                    'sep',
                    [
                        'icon' => 'h2',
                        'command' => 'toggleHeading',
                        'active' => 'heading',
                        'attrs' => ['level' => 2],
                        'label' => 'Heading 2',
                    ],
                    [
                        'icon' => 'h3',
                        'command' => 'toggleHeading',
                        'active' => 'heading',
                        'attrs' => ['level' => 3],
                        'label' => 'Heading 3',
                    ],
                    'sep',
                    [
                        'icon' => 'list-bullet',
                        'command' => 'toggleBulletList',
                        'active' => 'bulletList',
                        'label' => 'Bullet list',
                    ],
                    [
                        'icon' => 'numbered-list',
                        'command' => 'toggleOrderedList',
                        'active' => 'orderedList',
                        'label' => 'Numbered list',
                    ],
                    [
                        'icon' => 'code-bracket',
                        'command' => 'toggleCodeBlock',
                        'active' => 'codeBlock',
                        'label' => 'Code block',
                    ],
                ];
            @endphp

            @foreach ($tools as $tool)
                @if ($tool === 'sep')
                    <flux:separator vertical class="mx-1" />
                @else
                    <flux:button type="button" size="sm" variant="subtle" :icon="$tool['icon']"
                        aria-label="{{ $tool['label'] }}" x-on:mousedown.prevent="null"
                        x-on:click="run('{{ $tool['command'] }}', @js($tool['attrs'] ?? null))"
                        x-bind:class="isActive('{{ $tool['active'] }}', @js($tool['attrs'] ?? null)) &&
                            'bg-zinc-200 dark:bg-zinc-700'" />
                @endif
            @endforeach
        </div>
        <div x-ref="editor" class="min-h-72 p-4"></div>
    </div>
    <flux:error name="body" />

    <div class="flex justify-end gap-2">
        <flux:button :href="route('notes.index', $folderId === null ? [] : ['folder' => $folderId])" wire:navigate
            variant="subtle">
            Cancel
        </flux:button>
        <flux:button wire:click="save" variant="primary">Save note</flux:button>
    </div>
    </div>
</div>
