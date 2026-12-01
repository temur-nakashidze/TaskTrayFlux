<?php

use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Enums\AttemptStatus;
use App\Modules\Quiz\Enums\QuizStatus;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizAttempt;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component
{
    public int $quizId;

    public function mount(int|string $quiz): void
    {
        $record = $this->findOwnedQuiz($quiz);
        $this->authorize('view', $record);
        $this->quizId = (int) $record->getKey();
    }

    public function retry(): void
    {
        $quiz = $this->findOwnedQuiz($this->quizId);
        $this->authorize('update', $quiz);
        abort_unless($quiz->status === QuizStatus::Failed, 409);

        DB::transaction(function () use ($quiz): void {
            $quiz->forceFill([
                'status' => QuizStatus::Pending,
                'error_message' => null,
            ])->save();
        });

        \App\Modules\Quiz\Jobs\GenerateQuizJob::dispatch($quiz);
    }

    public function startAttempt(): RedirectResponse
    {
        $quiz = $this->findOwnedQuiz($this->quizId);
        $this->authorize('update', $quiz);
        abort_unless($quiz->status === QuizStatus::Ready, 409);

        $attempt = QuizAttempt::query()->create([
            'quiz_id' => $quiz->getKey(),
            'user_id' => Auth::id(),
            'status' => AttemptStatus::InProgress,
            'started_at' => now(),
        ]);

        return redirect()->route('quiz.attempt', ['attempt' => $attempt->getKey()]);
    }

    public function render(): View
    {
        $quiz = $this->findOwnedQuiz($this->quizId);
        $source = $quiz->source;
        $sourceIsStale = $source instanceof QuizSource
            && hash('sha256', $source->quizSourceMarkdown()) !== $quiz->source_hash;
        $sourceToken = $source instanceof QuizSource
            ? $source->getMorphClass().':'.$source->getKey()
            : null;

        return $this->view()
            ->with([
                'quiz' => $quiz->load('questions'),
                'source' => $source instanceof QuizSource ? $source : null,
                'sourceWasDeleted' => $source === null && $quiz->source_type !== null,
                'staleSourceUrl' => $sourceIsStale
                    ? route('quiz.create', [
                        'source' => $sourceToken,
                        'settings' => $quiz->settings,
                    ])
                    : null,
                'shouldPoll' => in_array($quiz->status, [QuizStatus::Pending, QuizStatus::Generating], true),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $quiz->title,
            ]);
    }

    private function findOwnedQuiz(int|string $id): Quiz
    {
        return Quiz::query()
            ->where('user_id', Auth::id())
            ->whereKey($id)
            ->firstOrFail();
    }
};
?>

<main class="mx-auto flex w-full max-w-5xl flex-col gap-8" @if ($shouldPoll) wire:poll.2s @endif>
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-2">
            <flux:heading size="xl">{{ $quiz->title }}</flux:heading>
            <flux:subheading>
                @if ($source instanceof \App\Modules\Quiz\Contracts\QuizSource)
                    Source:
                    <a href="{{ $source->quizSourceUrl() }}" wire:navigate class="underline">{{ $quiz->source_title }}</a>
                @elseif ($sourceWasDeleted)
                    Source note was deleted
                @else
                    No linked note (Markdown provided directly)
                @endif
            </flux:subheading>
        </div>
        <div class="flex items-center gap-3">
            @if ($quiz->status === \App\Modules\Quiz\Enums\QuizStatus::Ready)
                <flux:button variant="primary" wire:click="startAttempt">Start attempt</flux:button>
            @endif
            <flux:badge>{{ ucfirst($quiz->status->value) }}</flux:badge>
        </div>
    </header>

    @if ($staleSourceUrl !== null)
        <flux:callout variant="warning">
            <flux:callout.heading>The note changed since this quiz was generated</flux:callout.heading>
            <flux:callout.text>
                This quiz still uses the saved snapshot.
                <a href="{{ $staleSourceUrl }}" wire:navigate class="font-medium underline">Generate a new quiz from the updated note</a>
            </flux:callout.text>
        </flux:callout>
    @endif

    @if ($quiz->status === \App\Modules\Quiz\Enums\QuizStatus::Pending)
        <flux:card>
            <flux:text>Your quiz is waiting to be generated.</flux:text>
        </flux:card>
    @elseif ($quiz->status === \App\Modules\Quiz\Enums\QuizStatus::Generating)
        <flux:card class="flex flex-col gap-3">
            <flux:heading size="lg">Generating your quiz</flux:heading>
            <flux:text>This page will update automatically when generation is complete.</flux:text>
            <div role="progressbar" aria-label="Generating quiz" class="h-1.5 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                <div class="h-full w-1/3 animate-pulse rounded-full bg-blue-600 dark:bg-blue-400"></div>
            </div>
        </flux:card>
    @elseif ($quiz->status === \App\Modules\Quiz\Enums\QuizStatus::Failed)
        <flux:card class="flex flex-col gap-4">
            <flux:callout variant="danger">
                <flux:callout.heading>Quiz generation failed</flux:callout.heading>
                <flux:callout.text>{{ $quiz->error_message }}</flux:callout.text>
            </flux:callout>
            <div>
                <flux:button variant="primary" wire:click="retry">Retry</flux:button>
            </div>
        </flux:card>
    @else
        <flux:card class="flex flex-col gap-4">
            <div class="flex flex-wrap gap-4">
                <flux:text>{{ $quiz->questions->count() }} questions</flux:text>
                <flux:text>Difficulty: {{ ucfirst($quiz->settings['difficulty'] ?? 'medium') }}</flux:text>
                <flux:text>Created {{ $quiz->created_at->diffForHumans() }}</flux:text>
            </div>
            <flux:heading size="lg">Questions</flux:heading>
            <ol class="flex flex-col gap-4">
                @foreach ($quiz->questions as $question)
                    <li wire:key="question-{{ $question->id }}" class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <div class="flex flex-col gap-2">
                            <flux:badge>{{ ucfirst($question->type->value) }} · {{ ucfirst($question->difficulty->value) }}</flux:badge>
                            <flux:text>{{ $question->text }}</flux:text>
                        </div>
                    </li>
                @endforeach
            </ol>
        </flux:card>
    @endif
</main>
