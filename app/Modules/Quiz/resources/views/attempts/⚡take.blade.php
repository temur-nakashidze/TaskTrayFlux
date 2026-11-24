<?php

use App\Modules\Quiz\Enums\AttemptStatus;
use App\Modules\Quiz\Enums\QuestionType;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Models\QuizAttemptAnswer;
use App\Modules\Quiz\Models\QuizQuestion;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public QuizAttempt $attempt;

    public int $questionIndex = 0;

    public array $answers = [];

    public function mount(QuizAttempt $attempt): void
    {
        $this->authorize('view', $attempt);

        $this->attempt = $attempt->load(['quiz.questions' => fn ($query) => $query->orderBy('position')]);

        foreach ($this->attempt->answers as $answer) {
            $this->answers[$answer->question_id] = $answer->question->type === QuestionType::Mcq
                ? $answer->selected_key
                : $answer->answer_text;
        }

        if ($this->attempt->status === AttemptStatus::Submitted || $this->attempt->status === AttemptStatus::Grading || $this->attempt->status === AttemptStatus::Graded) {
            abort(409, 'This attempt has already been submitted.');
        }

        $this->attempt->forceFill([
            'status' => AttemptStatus::InProgress,
            'started_at' => $this->attempt->started_at ?? now(),
        ])->save();
    }

    public function previousQuestion(): void
    {
        if ($this->questionIndex > 0) {
            $this->questionIndex--;
        }
    }

    public function nextQuestion(): void
    {
        $totalQuestions = $this->attempt->quiz->questions->count();

        if ($this->questionIndex < $totalQuestions - 1) {
            $this->questionIndex++;
        }
    }

    public function jumpToQuestion(int $index): void
    {
        if ($index >= 0 && $index < $this->attempt->quiz->questions->count()) {
            $this->questionIndex = $index;
        }
    }

    public function updatedAnswers($value, $key): void
    {
        $this->saveCurrentAnswer();
    }

    public function submit(): void
    {
        $this->persistAllAnswers();

        $this->attempt->forceFill([
            'status' => AttemptStatus::Submitted,
            'submitted_at' => now(),
        ])->save();

        \App\Modules\Quiz\Jobs\GradeAttemptJob::dispatchSync($this->attempt->fresh());

        $this->redirectRoute('quiz.result', ['attempt' => $this->attempt->getKey()]);
    }

    public function render(): View
    {
        $this->persistAllAnswers();

        $question = $this->currentQuestion();

        return $this->view()
            ->with([
                'question' => $question,
                'questions' => $this->attempt->quiz->questions,
                'totalQuestions' => $this->attempt->quiz->questions->count(),
                'progressPercentage' => $this->attempt->quiz->questions->count() > 0
                    ? (($this->questionIndex + 1) / $this->attempt->quiz->questions->count()) * 100
                    : 0,
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $this->attempt->quiz->title,
            ]);
    }

    private function currentQuestion(): ?QuizQuestion
    {
        return $this->attempt->quiz->questions->get($this->questionIndex);
    }

    private function saveCurrentAnswer(): void
    {
        $question = $this->currentQuestion();

        if ($question === null) {
            return;
        }

        $value = $this->answers[$question->getKey()] ?? null;

        if ($value === null || $value === '') {
            $this->attempt->answers()->where('question_id', $question->getKey())->delete();

            return;
        }

        $answer = $this->attempt->answers()->firstOrNew(['question_id' => $question->getKey()]);

        if ($question->type === QuestionType::Mcq) {
            $answer->selected_key = (string) $value;
            $answer->answer_text = null;
        } else {
            $answer->answer_text = (string) $value;
            $answer->selected_key = null;
        }

        $answer->save();
    }

    private function persistAllAnswers(): void
    {
        foreach ($this->attempt->quiz->questions as $question) {
            $value = $this->answers[$question->getKey()] ?? null;

            if ($value === null || $value === '') {
                $this->attempt->answers()->where('question_id', $question->getKey())->delete();

                continue;
            }

            $answer = $this->attempt->answers()->firstOrNew(['question_id' => $question->getKey()]);

            if ($question->type === QuestionType::Mcq) {
                $answer->selected_key = (string) $value;
                $answer->answer_text = null;
            } else {
                $answer->answer_text = (string) $value;
                $answer->selected_key = null;
            }

            $answer->save();
        }
    }
}
?>

<main class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-2">
            <flux:subheading>{{ $attempt->quiz->title }}</flux:subheading>
            <flux:heading size="lg">Question {{ $questionIndex + 1 }} of {{ $totalQuestions }}</flux:heading>
        </div>
        <flux:badge>{{ ucfirst($attempt->status->value) }}</flux:badge>
    </header>

    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900/60">
        <div class="mb-2 flex items-center justify-between text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
            <span>Progress</span>
            <span>{{ (int) round($progressPercentage) }}%</span>
        </div>
        <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800">
            <div class="h-full rounded-full bg-blue-600 transition-all dark:bg-blue-400" style="width: {{ $progressPercentage }}%"></div>
        </div>
    </div>

    @if ($question !== null)
        <flux:card class="flex flex-col gap-6">
            <div class="flex flex-col gap-2">
                <flux:badge>{{ ucfirst($question->type->value) }}</flux:badge>
                <flux:heading size="lg">{{ $question->text }}</flux:heading>
            </div>

            @if ($question->type === QuestionType::Mcq)
                <div class="grid gap-3">
                    @foreach ($question->options ?? [] as $option)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 p-3 transition hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600">
                            <input
                                type="radio"
                                name="question-{{ $question->id }}"
                                value="{{ $option['key'] }}"
                                wire:model.live="answers.{{ $question->id }}"
                                class="mt-1"
                            >
                            <span class="flex-1">
                                <span class="font-medium text-zinc-900 dark:text-white">{{ $option['key'] }}</span>
                                <span class="ml-2 text-zinc-700 dark:text-zinc-200">{{ $option['text'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @else
                <flux:textarea wire:model.live="answers.{{ $question->id }}" placeholder="Type your answer here..." rows="8" />
            @endif
        </flux:card>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($questions as $index => $item)
                <button
                    type="button"
                    wire:click="jumpToQuestion({{ $index }})"
                    class="h-9 w-9 rounded-full border text-sm font-medium {{ $index === $questionIndex ? 'border-blue-600 bg-blue-600 text-white dark:border-blue-400 dark:bg-blue-400 dark:text-zinc-900' : 'border-zinc-300 bg-white text-zinc-700 hover:border-zinc-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200' }}"
                    aria-label="Go to question {{ $index + 1 }}"
                >
                    {{ $index + 1 }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <flux:button variant="ghost" wire:click="previousQuestion" :disabled="$questionIndex === 0">Previous</flux:button>
            @if ($questionIndex < $totalQuestions - 1)
                <flux:button variant="primary" wire:click="nextQuestion">Next</flux:button>
            @else
                <flux:button variant="primary" wire:click="submit">Submit</flux:button>
            @endif
        </div>
    </div>
</main>
