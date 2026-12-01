<?php

use App\Modules\Quiz\Actions\Folders\CreateQuizFolder;
use App\Modules\Quiz\Actions\Folders\DeleteQuizFolder;
use App\Modules\Quiz\Actions\Folders\UpdateQuizFolder;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Models\QuizFolder;
use App\Modules\Shared\Enums\PaletteColor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public ?int $activeTopicId = null;

    public bool $showTopicModal = false;

    #[Locked]
    public ?int $editingTopicId = null;

    public string $topicName = '';

    public string $topicColor = 'slate';

    public function mount(): void
    {
        $topicId = request()->route('topic') ?? (request()->route('folder') ?? request()->query('topic'));

        if (is_numeric($topicId)) {
            $this->activeTopicId = auth()->user()->quizFolders()->whereKey($topicId)->value('id');

            return;
        }

        $quizId = request()->route('quiz');

        if (is_numeric($quizId)) {
            $this->activeTopicId = Quiz::query()->where('user_id', auth()->id())->whereKey($quizId)->value('folder_id');

            return;
        }

        $attemptId = request()->route('attempt');

        if (is_numeric($attemptId)) {
            $quizId = QuizAttempt::query()->where('user_id', auth()->id())->whereKey($attemptId)->value('quiz_id');

            if ($quizId !== null) {
                $this->activeTopicId = Quiz::query()->where('user_id', auth()->id())->whereKey($quizId)->value('folder_id');
            }
        }
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, QuizFolder> */
    #[Computed]
    public function topics(): \Illuminate\Database\Eloquent\Collection
    {
        return auth()->user()->quizFolders()->withCount('quizzes')->ordered()->get();
    }

    public function openCreateTopic(): void
    {
        $this->resetValidation();
        $this->editingTopicId = null;
        $this->topicName = '';
        $this->topicColor = PaletteColor::Slate->value;
        $this->showTopicModal = true;
    }

    public function openRenameTopic(int $topicId): void
    {
        $topic = auth()->user()->quizFolders()->findOrFail($topicId);

        $this->resetValidation();
        $this->editingTopicId = (int) $topic->getKey();
        $this->topicName = $topic->name;
        $this->topicColor = $topic->color->value;
        $this->showTopicModal = true;
    }

    public function saveTopic(CreateQuizFolder $createTopic, UpdateQuizFolder $updateTopic): void
    {
        $validated = $this->validate([
            'topicName' => ['required', 'string', 'max:100'],
            'topicColor' => ['required', Rule::enum(PaletteColor::class)],
        ]);
        $name = trim($validated['topicName']);

        if ($name === '') {
            $this->addError('topicName', 'The topic name field is required.');

            return;
        }

        if ($this->editingTopicId !== null) {
            $updateTopic->handle(auth()->user(), $this->editingTopicId, $name, $validated['topicColor']);
        } else {
            $createTopic->handle(auth()->user(), $name, $validated['topicColor']);
        }

        $this->closeTopicModal();
        unset($this->topics);
        $this->dispatch('quiz-topics-updated');
    }

    public function deleteTopic(DeleteQuizFolder $deleteTopic, int $topicId): void
    {
        $topic = auth()->user()->quizFolders()->findOrFail($topicId);
        $deleteTopic->handle($topic);

        if ($this->activeTopicId === $topicId) {
            $this->redirectRoute('quiz.index', navigate: true);

            return;
        }

        unset($this->topics);
        $this->dispatch('quiz-topics-updated');
    }

    #[On('quiz-topics-updated')]
    public function refreshTopics(): void
    {
        unset($this->topics);
    }

    public function closeTopicModal(): void
    {
        $this->showTopicModal = false;
        $this->reset('editingTopicId', 'topicName', 'topicColor');
    }
};
?>

<div class="flex flex-col gap-4">
    <nav class="flex flex-col gap-1" aria-label="Quiz navigation">
        <x-ui.sidebar-action :href="route('quiz.index')" active-when="quiz.index" icon="graduation-cap-ph" wire:navigate>
            All quizzes
        </x-ui.sidebar-action>
    </nav>

    <x-ui.branched-navmenu label="Topics" :branch-count="$this->topics->count()">
        <x-slot:action>
            <flux:button wire:click="openCreateTopic" icon="plus" variant="ghost" size="xs" aria-label="New topic"
                title="New topic" />
        </x-slot:action>

        @forelse ($this->topics as $topic)
            <x-ui.branched-navmenu.item :item-id="$topic->getKey()" :label="$topic->name" :active="$activeTopicId === (int) $topic->getKey()" :href="route('quiz.topic', ['topic' => $topic->getKey()])"
                icon="tag-ph" :color="$topic->color" context>
                <x-slot:count>
                    @if ($topic->quizzes_count > 0)
                        <flux:badge icon="graduation-cap-ph" size="sm">{{ $topic->quizzes_count }}</flux:badge>
                    @endif
                </x-slot:count>

                <x-slot:context-menu>
                    <x-ui.context-menu.item icon="pencil" wire:click="openRenameTopic({{ $topic->getKey() }})">
                        Rename topic
                    </x-ui.context-menu.item>
                    <x-ui.context-menu.item icon="trash" danger wire:click="deleteTopic({{ $topic->getKey() }})"
                        wire:confirm="Delete this topic? Its quizzes will become unassigned.">
                        Delete topic
                    </x-ui.context-menu.item>
                </x-slot:context-menu>
            </x-ui.branched-navmenu.item>
        @empty
            <x-ui.empty-state icon="tag-ph" heading="No topics yet"
                description="Create a topic to organize your quizzes." size="sm"
                class="py-6 in-data-flux-sidebar-collapsed-desktop:hidden">
                <x-slot:action>
                    <flux:button wire:click="openCreateTopic" icon="plus" size="sm" variant="filled-bordered">
                        Create topic
                    </flux:button>
                </x-slot:action>
            </x-ui.empty-state>
        @endforelse
    </x-ui.branched-navmenu>

    <nav class="mt-4 flex flex-col gap-1" aria-label="Quiz actions">
        <x-ui.sidebar-action :href="route('quiz.settings')" active-when="quiz.settings" icon="cog" wire:navigate>
            Generation settings
        </x-ui.sidebar-action>
    </nav>

    <flux:modal wire:model="showTopicModal" class="md:w-96">
        <form wire:submit="saveTopic" class="space-y-6">
            <flux:heading size="lg">{{ $editingTopicId === null ? 'Create topic' : 'Edit topic' }}</flux:heading>
            <flux:field>
                <flux:label>Topic name</flux:label>
                <flux:input wire:model="topicName" maxlength="100" />
                <flux:error name="topicName" />
            </flux:field>
            <flux:field>
                <flux:label>Color</flux:label>
                <x-ui.color-picker wire:model.live="topicColor" />
                <flux:error name="topicColor" />
            </flux:field>
            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button type="button" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="filled-bordered">Save topic</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
