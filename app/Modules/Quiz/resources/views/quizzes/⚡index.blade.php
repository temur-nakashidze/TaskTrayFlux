<?php

use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $sourceFilter = 'all';

    #[Locked]
    public ?int $folderId = null;

    public function mount(int|string|null $folder = null): void
    {
        if ($folder === null) {
            return;
        }

        $folderId = Auth::user()->quizFolders()->whereKey($folder)->value('id');
        abort_if($folderId === null, 404);

        $this->folderId = (int) $folderId;
    }

    public function updatedSourceFilter(): void
    {
        $this->validate([
            'sourceFilter' => ['required', Rule::in(['all', 'linked', 'direct'])],
        ]);

        $this->resetPage();
    }

    public function moveQuiz(int $quizId, string $folderId): void
    {
        $quiz = Quiz::query()
            ->where('user_id', Auth::id())
            ->whereKey($quizId)
            ->firstOrFail();
        $this->authorize('update', $quiz);

        $folder = null;

        if ($folderId !== '') {
            $validated = Validator::make(
                ['folderId' => $folderId],
                ['folderId' => ['required', 'integer']],
            )->validate();
            $folder = Auth::user()->quizFolders()->findOrFail((int) $validated['folderId']);
        }

        $quiz->folder()->associate($folder);
        $quiz->save();
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorize('viewAny', Quiz::class);

        $query = Quiz::query()
            ->where('user_id', Auth::id())
            ->with('source')
            ->withCount('questions')
            ->withMax('attempts', 'score_percent')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($this->folderId !== null) {
            $query->where('folder_id', $this->folderId);
        }

        if ($this->sourceFilter === 'linked') {
            $query->whereNotNull('source_type')
                ->whereNotNull('source_id');
        } elseif ($this->sourceFilter === 'direct') {
            $query->whereNull('source_id');
        }

        return $this->view()
            ->with([
                'quizzes' => $query->paginate(10),
                'currentFolder' => $this->folderId === null
                    ? null
                    : Auth::user()->quizFolders()->findOrFail($this->folderId),
                'folderOptions' => Auth::user()->quizFolders()->orderBy('name')->orderBy('id')->get(),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $this->folderId === null ? 'Your tests' : 'Test folder',
            ]);
    }
};
?>

<main class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-2">
            <flux:heading size="xl">{{ $currentFolder?->name ?? 'Your tests' }}</flux:heading>
            <flux:subheading>Review generated tests and continue where you left off.</flux:subheading>
        </div>
        <flux:button
            :href="route('quiz.create', $currentFolder === null ? [] : ['folder' => $currentFolder->getKey()])"
            wire:navigate
            variant="primary"
        >New test</flux:button>
    </header>

    <flux:field class="max-w-xs">
        <flux:label>Filter by source</flux:label>
        <flux:select wire:model.live="sourceFilter">
            <flux:select.option value="all">All tests</flux:select.option>
            <flux:select.option value="linked">From a note</flux:select.option>
            <flux:select.option value="direct">No linked note</flux:select.option>
        </flux:select>
    </flux:field>

    @if ($quizzes->isEmpty())
        <flux:card>
            <div class="flex flex-col items-start gap-4">
                <flux:text>{{ $currentFolder === null ? 'You have not created any tests yet.' : 'This folder has no tests yet.' }}</flux:text>
                <flux:button
                    :href="route('quiz.create', $currentFolder === null ? [] : ['folder' => $currentFolder->getKey()])"
                    wire:navigate
                    variant="primary"
                >Create your first test</flux:button>
            </div>
        </flux:card>
    @else
        <section class="flex flex-col gap-3">
            @foreach ($quizzes as $quiz)
                <flux:card wire:key="quiz-{{ $quiz->id }}">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-2">
                            <div class="flex flex-wrap items-center gap-3">
                                <flux:heading size="lg">{{ $quiz->title }}</flux:heading>
                                <flux:badge>{{ ucfirst($quiz->status->value) }}</flux:badge>
                            </div>
                            <flux:text>
                                @if ($quiz->source instanceof QuizSource)
                                    From {{ $quiz->source->quizSourceTitle() }}
                                @elseif ($quiz->source_type !== null)
                                    Source note was deleted
                                @else
                                    Markdown provided directly
                                @endif
                                · {{ $quiz->questions_count }} questions
                                · Created {{ $quiz->created_at->diffForHumans() }}
                            </flux:text>
                            @if ($quiz->attempts_max_score_percent !== null)
                                <flux:text>Best score: {{ number_format((float) $quiz->attempts_max_score_percent, 1) }}%</flux:text>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-end gap-2">
                            <flux:field>
                                <flux:label class="sr-only">Folder</flux:label>
                                <flux:select
                                    wire:change="moveQuiz({{ $quiz->getKey() }}, $event.target.value)"
                                    aria-label="Move {{ $quiz->title }} to folder"
                                >
                                    <flux:select.option value="" :selected="$quiz->folder_id === null">No folder</flux:select.option>
                                    @foreach ($folderOptions as $folderOption)
                                        <flux:select.option
                                            value="{{ $folderOption->getKey() }}"
                                            :selected="$quiz->folder_id === $folderOption->getKey()"
                                        >
                                            {{ $folderOption->name }}
                                        </flux:select.option>
                                    @endforeach
                                </flux:select>
                            </flux:field>
                            <flux:button :href="route('quiz.show', ['quiz' => $quiz->getKey()])" wire:navigate>
                                Open
                            </flux:button>
                        </div>
                    </div>
                </flux:card>
            @endforeach
        </section>

        {{ $quizzes->links() }}
    @endif
</main>
