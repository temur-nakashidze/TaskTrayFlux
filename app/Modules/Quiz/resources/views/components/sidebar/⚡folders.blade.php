<?php

use App\Modules\Quiz\Actions\Folders\BuildQuizFolderTree;
use App\Modules\Quiz\Actions\Folders\CreateQuizFolder;
use App\Modules\Quiz\Actions\Folders\DeleteQuizFolder;
use App\Modules\Quiz\Actions\Folders\UpdateQuizFolder;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Models\QuizFolder;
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
        $folderId = request()->route('folder') ?? request()->query('folder');

        if (is_numeric($folderId)) {
            $this->activeFolderId = auth()->user()->quizFolders()->whereKey($folderId)->value('id');

            return;
        }

        $quizId = request()->route('quiz');

        if (is_numeric($quizId)) {
            $this->activeFolderId = Quiz::query()
                ->where('user_id', auth()->id())
                ->whereKey($quizId)
                ->value('folder_id');

            return;
        }

        $attemptId = request()->route('attempt');

        if (is_numeric($attemptId)) {
            $quizId = QuizAttempt::query()
                ->where('user_id', auth()->id())
                ->whereKey($attemptId)
                ->value('quiz_id');

            if ($quizId !== null) {
                $this->activeFolderId = Quiz::query()
                    ->where('user_id', auth()->id())
                    ->whereKey($quizId)
                    ->value('folder_id');
            }
        }
    }

    /** @return list<array{folder: QuizFolder, children: array}> */
    #[Computed]
    public function folderTree(): array
    {
        $folders = auth()->user()->quizFolders()->withCount('quizzes')->ordered()->get();

        return app(BuildQuizFolderTree::class)->handle($folders);
    }

    /** @return list<int> */
    #[Computed]
    public function expandedFolderIds(): array
    {
        if ($this->activeFolderId === null) {
            return [];
        }

        $folder = auth()->user()->quizFolders()->find($this->activeFolderId);
        $expandedFolderIds = [];

        while ($folder !== null) {
            $expandedFolderIds[] = (int) $folder->getKey();
            $folder = $folder->parentFolder;
        }

        return $expandedFolderIds;
    }

    public function openCreateFolder(?int $parentFolderId = null): void
    {
        if ($parentFolderId !== null) {
            auth()->user()->quizFolders()->findOrFail($parentFolderId);
        }

        $this->resetValidation();
        $this->editingFolderId = null;
        $this->parentFolderId = $parentFolderId;
        $this->folderName = '';
        $this->showFolderModal = true;
    }

    public function openRenameFolder(int $folderId): void
    {
        $folder = auth()->user()->quizFolders()->findOrFail($folderId);

        $this->resetValidation();
        $this->editingFolderId = (int) $folder->getKey();
        $this->parentFolderId = $folder->parent_folder_id;
        $this->folderName = $folder->name;
        $this->showFolderModal = true;
    }

    public function saveFolder(CreateQuizFolder $createFolder, UpdateQuizFolder $updateFolder): void
    {
        $validated = $this->validate([
            'folderName' => ['required', 'string', 'max:100'],
        ]);
        $name = trim($validated['folderName']);

        if ($name === '') {
            $this->addError('folderName', 'The folder name field is required.');

            return;
        }

        if ($this->editingFolderId !== null) {
            $updateFolder->handle(auth()->user(), $this->editingFolderId, $name);
        } else {
            $createFolder->handle(auth()->user(), $name, $this->parentFolderId);
        }

        $this->closeFolderModal();
        unset($this->folderTree);
        $this->dispatch('quiz-folders-updated');
    }

    public function deleteFolder(DeleteQuizFolder $action, int $folderId): void
    {
        $folder = auth()->user()->quizFolders()->findOrFail($folderId);
        $activeFolder = $this->activeFolderId === null
            ? null
            : auth()->user()->quizFolders()->find($this->activeFolderId);

        while ($activeFolder !== null && $activeFolder->getKey() !== $folder->getKey()) {
            $activeFolder = $activeFolder->parentFolder;
        }

        $action->handle($folder);

        if ($activeFolder !== null) {
            $this->redirectRoute('quiz.index', navigate: true);

            return;
        }

        unset($this->folderTree, $this->expandedFolderIds);
        $this->dispatch('quiz-folders-updated');
    }

    public function moveFolder(int $folderId, int $position): void
    {
        $folder = auth()->user()->quizFolders()->findOrFail($folderId);
        $folder->moveToPosition($position);

        unset($this->folderTree);
        $this->dispatch('quiz-folders-updated');
    }

    #[On('quiz-folders-updated')]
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
    <x-ui.branched-navmenu
        label="Test folders"
        :href="route('quiz.index')"
        href-label="All tests"
        sort="moveFolder"
        sort-group="quiz-folders-root"
    >
        <x-slot:icon>
            <flux:icon name="graduation-cap-ph" variant="duotone" />
        </x-slot:icon>
        <x-slot:action>
            <flux:button
                wire:click="openCreateFolder"
                icon="plus"
                variant="ghost"
                size="xs"
                aria-label="New test folder"
                title="New test folder"
            />
        </x-slot:action>

        @forelse ($this->folderTree as $node)
            @include('quiz::components.sidebar.folder-node', [
                'node' => $node,
                'activeFolderId' => $activeFolderId,
                'expandedFolderIds' => $this->expandedFolderIds,
            ])
        @empty
            <li class="collapsed:hidden list-none px-2 py-2 text-sm text-zinc-500 dark:text-zinc-400">
                No folders yet.
                <button type="button" wire:click="openCreateFolder" class="text-accent font-medium hover:underline">
                    Add one
                </button>
            </li>
        @endforelse

    </x-ui.branched-navmenu>

    <nav class="mt-4 flex flex-col gap-1" aria-label="Test actions">
        <a
            href="{{ route('quiz.create', $activeFolderId === null ? [] : ['folder' => $activeFolderId]) }}"
            wire:navigate
            @class([
                'flex h-9 min-w-0 items-center gap-1 rounded-sm border px-1 transition-colors',
                'bg-zinc-50 border-zinc-900/20 dark:bg-zinc-800/60 dark:border-zinc-50/10' => request()->routeIs('quiz.create'),
                'border-transparent hover:bg-zinc-50/80 hover:border-zinc-900/10 dark:hover:bg-zinc-800/20 dark:hover:border-zinc-50/10' => !request()->routeIs('quiz.create'),
            ])
            @if (request()->routeIs('quiz.create')) aria-current="page" @endif
        >
            <span
                @class([
                    'flex min-w-0 flex-1 items-center gap-1 font-mono',
                    'text-zinc-800 dark:text-white font-medium' => request()->routeIs('quiz.create'),
                    'text-zinc-600 dark:text-zinc-300' => !request()->routeIs('quiz.create'),
                ])
            >
                <flux:icon name="plus" class="size-6" />
                <span class="truncate">Generate test</span>
            </span>
        </a>

        <a
            href="{{ route('quiz.settings') }}"
            wire:navigate
            @class([
                'flex h-9 min-w-0 items-center gap-1 rounded-sm border px-1 transition-colors',
                'bg-zinc-50 border-zinc-900/20 dark:bg-zinc-800/60 dark:border-zinc-50/10' => request()->routeIs('quiz.settings'),
                'border-transparent hover:bg-zinc-50/80 hover:border-zinc-900/10 dark:hover:bg-zinc-800/20 dark:hover:border-zinc-50/10' => !request()->routeIs('quiz.settings'),
            ])
            @if (request()->routeIs('quiz.settings')) aria-current="page" @endif
        >
            <span
                @class([
                    'flex min-w-0 flex-1 items-center gap-1 font-mono',
                    'text-zinc-800 dark:text-white font-medium' => request()->routeIs('quiz.settings'),
                    'text-zinc-600 dark:text-zinc-300' => !request()->routeIs('quiz.settings'),
                ])
            >
                <flux:icon name="cog" class="size-6" />
                <span class="truncate">Generation settings</span>
            </span>
        </a>
    </nav>

    <flux:modal wire:model="showFolderModal" class="md:w-96">
        <form wire:submit="saveFolder" class="space-y-6">
            <flux:heading size="lg">{{ $editingFolderId === null ? 'Create folder' : 'Rename folder' }}</flux:heading>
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
