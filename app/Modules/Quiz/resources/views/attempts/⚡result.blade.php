<?php

use App\Modules\Quiz\Models\QuizAttempt;
use Illuminate\Contracts\View\View;
use Livewire\Component;

new class extends Component
{
    public QuizAttempt $attempt;

    public function mount(QuizAttempt $attempt): void
    {
        $this->authorize('view', $attempt);
        $this->attempt = $attempt->load(['quiz.questions', 'answers.question']);
    }

    public function render(): View
    {
        $this->attempt = $this->attempt->fresh(['quiz.questions', 'answers.question']);

        return $this->view()
            ->with([
                'attempt' => $this->attempt,
                'questions' => $this->attempt->quiz->questions,
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $this->attempt->quiz->title.' results',
            ]);
    }
}
?>

<main class="mx-auto flex w-full max-w-5xl flex-col gap-6" @if ($attempt->status->value === 'grading') wire:poll.2s @endif>
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-2">
            <flux:subheading>{{ $attempt->quiz->title }}</flux:subheading>
            <flux:heading size="xl">Results</flux:heading>
        </div>
        <flux:badge>{{ ucfirst($attempt->status->value) }}</flux:badge>
    </header>

    @if ($attempt->status->value === 'grading')
        <flux:card>
            <flux:text>We are grading your answers now. This page will refresh automatically.</flux:text>
        </flux:card>
    @else
        <flux:card class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-4">
                <flux:text><strong>{{ number_format((float) $attempt->score_percent, 1) }}%</strong> score</flux:text>
                <flux:text>{{ $attempt->mcq_correct ?? 0 }}/{{ $attempt->mcq_total ?? 0 }} MCQ correct</flux:text>
            </div>
        </flux:card>

        <div class="flex flex-col gap-4">
            @foreach ($questions as $question)
                @php
                    $answer = $attempt->answers->firstWhere('question_id', $question->id);
                @endphp
                <flux:card class="flex flex-col gap-4">
                    <div class="flex flex-col gap-2">
                        <flux:badge>{{ ucfirst($question->type->value) }}</flux:badge>
                        <flux:heading size="lg">{{ $question->text }}</flux:heading>
                    </div>

                    @if ($question->type->value === 'mcq')
                        <flux:text>
                            Your answer: <strong>{{ $answer?->selected_key ?? 'No answer' }}</strong>
                        </flux:text>
                        <flux:text>Correct answer: <strong>{{ $question->correct_key }}</strong></flux:text>
                    @else
                        <flux:text>
                            Your answer: {{ $answer?->answer_text ?? 'No answer provided.' }}
                        </flux:text>
                        <flux:text>Reference answer: {{ $question->reference_answer }}</flux:text>
                    @endif

                    <flux:text>
                        Score: {{ number_format((float) ($answer?->score ?? 0), 1) }}/{{ $question->type->value === 'mcq' ? '1' : '10' }}
                    </flux:text>
                    <flux:text>{{ $answer?->feedback ?? 'No feedback available.' }}</flux:text>
                </flux:card>
            @endforeach
        </div>
    @endif
</main>
