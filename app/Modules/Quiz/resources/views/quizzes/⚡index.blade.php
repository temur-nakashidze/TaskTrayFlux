<?php

use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';

    /** @var list<string> */
    public array $difficulties = [];

    public string $topicFilter = '';

    #[Locked]
    public ?int $topicPageId = null;

    public function mount(int|string|null $topic = null, int|string|null $folder = null): void
    {
        $topicId = $topic ?? $folder;

        if ($topicId === null) {
            return;
        }

        $topicId = Auth::user()->quizFolders()->whereKey($topicId)->value('id');
        abort_if($topicId === null, 404);

        $this->topicPageId = (int) $topicId;
    }

    public function updatedSearch(): void
    {
        $this->validate(['search' => ['string', 'max:100']]);

        $this->resetPage();
    }

    public function updatedDifficulties(): void
    {
        $this->validate([
            'difficulties' => ['array'],
            'difficulties.*' => ['required', Rule::in(array_column(Difficulty::cases(), 'value'))],
        ]);

        $this->resetPage();
    }

    public function updatedTopicFilter(): void
    {
        if ($this->topicFilter !== '') {
            $this->validate([
                'topicFilter' => [
                    'required',
                    'integer',
                    Rule::exists('quiz_folders', 'id')->where('user_id', Auth::id()),
                ],
            ]);
        }

        $this->resetPage();
    }

    public function renameQuiz(int $quizId, string $title): void
    {
        $quiz = $this->findOwnedQuiz($quizId);
        $this->authorize('update', $quiz);

        $validated = Validator::make(
            ['title' => trim($title)],
            ['title' => ['required', 'string', 'max:255']],
        )->validate();

        $quiz->update(['title' => $validated['title']]);
    }

    public function deleteQuiz(int $quizId): void
    {
        $quiz = $this->findOwnedQuiz($quizId);
        $this->authorize('delete', $quiz);
        $quiz->delete();

        $this->resetPage();
        $this->dispatch('quiz-topics-updated');
    }

    private function findOwnedQuiz(int|string|null $quizId): Quiz
    {
        abort_if($quizId === null, 404);

        return Quiz::query()
            ->where('user_id', Auth::id())
            ->whereKey($quizId)
            ->firstOrFail();
    }

    public function render(): View
    {
        $this->authorize('viewAny', Quiz::class);

        $query = Quiz::query()
            ->where('user_id', Auth::id())
            ->with(['source', 'latestGradedAttempt', 'latestAttempt'])
            ->withCount('questions')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->topicPageId !== null) {
            $query->where('folder_id', $this->topicPageId);
        } elseif ($this->topicFilter !== '') {
            $query->where('folder_id', $this->topicFilter);
        }

        if ($this->search !== '') {
            $search = '%'.$this->search.'%';
            $query->where(function ($query) use ($search): void {
                $query->where('title', 'like', $search)
                    ->orWhere('source_title', 'like', $search);
            });
        }

        $validDifficulties = array_column(Difficulty::cases(), 'value');
        $selectedDifficulties = array_values(array_intersect($this->difficulties, $validDifficulties));

        if ($selectedDifficulties !== []) {
            $query->whereIn('settings->difficulty', $selectedDifficulties);
        }

        $currentTopic = $this->topicPageId === null
            ? null
            : Auth::user()->quizFolders()->findOrFail($this->topicPageId);

        return $this->view()
            ->with([
                'quizzes' => $query->paginate(12),
                'currentTopic' => $currentTopic,
                'topicOptions' => Auth::user()->quizFolders()->ordered()->get(),
                'difficultiesOptions' => Difficulty::cases(),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $currentTopic?->name ?? 'All quizzes',
            ]);
    }
};
?>

<main class="mx-auto flex w-full max-w-6xl flex-col gap-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-2">
            <flux:heading size="xl">{{ $currentTopic?->name ?? 'All quizzes' }}</flux:heading>
            <flux:subheading>Find a quiz, review your score, or pick up where you left off.</flux:subheading>
        </div>
        <flux:button
            :href="route('quiz.create', $currentTopic === null ? [] : ['topic' => $currentTopic->getKey()])"
            wire:navigate variant="filled-bordered">
            Generate quiz
        </flux:button>
    </header>

        <section class="flex flex-col gap-5" aria-label="Filter quizzes">
        <div class="grid gap-4 lg:grid-cols-[minmax(16rem,1fr)_minmax(16rem,auto)] lg:items-end">
            <flux:field>
                <flux:label>Search quizzes</flux:label>
                <flux:input type="search" wire:model.live.debounce.300ms="search" placeholder="Search by quiz or source"
                    icon="magnifying-glass" />
            </flux:field>

            @if ($currentTopic === null)
                <flux:field class="lg:min-w-56">
                    <flux:label>Topic</flux:label>
                    <flux:select wire:model.live="topicFilter">
                        <flux:select.option value="">All topics</flux:select.option>
                        @foreach ($topicOptions as $topicOption)
                            <flux:select.option value="{{ $topicOption->getKey() }}">
                                {{ $topicOption->name }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>
            @endif
        </div>

        <flux:checkbox.group wire:model.live="difficulties" variant="buttons" label="Difficulty">
            @foreach ($difficultiesOptions as $difficulty)
                <flux:checkbox :value="$difficulty->value" :label="$difficulty->name" />
            @endforeach
        </flux:checkbox.group>
    </section>

    @if ($quizzes->isEmpty())
        <flux:card>
            <div class="flex flex-col items-start gap-4">
                <flux:text>
                    @if ($search !== '' || $difficulties !== [] || $topicFilter !== '')
                        No quizzes match these filters.
                    @elseif ($currentTopic !== null)
                        This topic has no quizzes yet.
                    @else
                        You have not created any quizzes yet.
                    @endif
                </flux:text>
                @if ($search === '' && $difficulties === [] && $topicFilter === '')
                    <flux:button
                        :href="route('quiz.create', $currentTopic === null ? [] : ['topic' => $currentTopic->getKey()])"
                        wire:navigate variant="filled-bordered">
                        Create your first quiz
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Quizzes">
            @foreach ($quizzes as $quiz)
                @php
                    $difficulty = Difficulty::tryFrom($quiz->settings['difficulty'] ?? 'medium') ?? Difficulty::Medium;
                @endphp
                <x-ui.context-menu class="w-full">
                    <flux:card wire:key="quiz-{{ $quiz->id }}" :highlight="true" variant="soft" body="semeless"
                        size="md"
                        class="group/card relative flex h-full flex-col bg-white/30 transition-colors hover:border-accent/30 hover:shadow-none dark:bg-zinc-800/30">
                        <a href="{{ route('quiz.show', ['quiz' => $quiz->getKey()]) }}" wire:navigate
                            class="focus-visible:outline-accent absolute inset-0 rounded-[inherit] focus-visible:outline-2"
                            aria-label="Open {{ $quiz->title }}"></a>

                        <flux:card.header class="group/quiz-card shrink-0">
                            <div class="flex min-w-0 flex-col gap-2">
                                <x-ui.input-ghost wire:key="quiz-title-{{ $quiz->id }}" :value="$quiz->title"
                                    maxlength="255"
                                    x-on:save="$wire.renameQuiz({{ $quiz->id }}, $event.detail)"
                                    class="font-display relative z-20 text-lg font-medium text-zinc-700 dark:text-zinc-200" />
                                <flux:badge>{{ ucfirst($quiz->status->value) }}</flux:badge>
                            </div>
                        </flux:card.header>

                        <flux:card.body class="flex flex-1 flex-col gap-3 py-0">
                            <flux:text class="line-clamp-2 text-sm">
                                @if ($quiz->source instanceof QuizSource)
                                    Source: {{ $quiz->source->quizSourceTitle() }}
                                @elseif ($quiz->source_type !== null)
                                    Source note was deleted
                                @else
                                    Markdown provided directly
                                @endif
                            </flux:text>
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:badge icon="question-mark-circle">{{ $quiz->questions_count }} questions</flux:badge>
                                <flux:badge :color="$difficulty->color()">{{ ucfirst($difficulty->value) }}</flux:badge>
                            </div>
                        </flux:card.body>

                        <flux:card.footer class="flex items-center justify-between gap-3">
                            <div class="flex flex-col gap-1">
                                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">Score</flux:text>
                                @if ($quiz->latestGradedAttempt?->score_percent !== null)
                                    <flux:heading size="sm">{{ number_format((float) $quiz->latestGradedAttempt->score_percent, 1) }}%</flux:heading>
                                @elseif ($quiz->latestAttempt !== null)
                                    <flux:text class="text-sm">{{ ucfirst(str_replace('_', ' ', $quiz->latestAttempt->status->value)) }}</flux:text>
                                @else
                                    <flux:text class="text-sm">Not taken</flux:text>
                                @endif
                            </div>
                        </flux:card.footer>
                    </flux:card>

                    <x-slot:menu>
                        <x-ui.context-menu.item icon="trash" danger
                            wire:click="deleteQuiz({{ $quiz->getKey() }})"
                            wire:confirm="Delete this quiz, its questions, and its attempts? This cannot be undone.">
                            Delete quiz
                        </x-ui.context-menu.item>
                    </x-slot:menu>
                </x-ui.context-menu>
            @endforeach
        </section>

        {{ $quizzes->links() }}
    @endif

</main>
