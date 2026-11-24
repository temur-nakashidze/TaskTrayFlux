<?php

use App\Modules\Quiz\Actions\CreateQuiz;
use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $sourceAlias = '';

    #[Locked]
    public string $sourceId = '';

    public function mount(Model $source): void
    {
        abort_unless($source instanceof QuizSource && $source->exists && $source->getKey() !== null, 404);

        $resolvedSource = app(CreateQuiz::class)->resolveSource(
            $this->authenticatedUser(),
            $source->getMorphClass(),
            $source->getKey(),
        );

        $this->sourceAlias = $resolvedSource->getMorphClass();
        $this->sourceId = (string) $resolvedSource->getKey();
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();
        $source = app(CreateQuiz::class)->resolveSource(
            $user,
            $this->sourceAlias,
            $this->sourceId,
        );
        $quizzes = Quiz::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->withCount('questions')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $this->view()->with([
            'quizzes' => $quizzes,
            'createUrl' => route('quiz.create', [
                'source' => $this->sourceAlias.':'.$this->sourceId,
            ]),
        ]);
    }

    private function authenticatedUser(): Authenticatable
    {
        $user = Auth::user();

        abort_unless($user instanceof Authenticatable, 403);

        return $user;
    }
};
?>

<section class="flex flex-col gap-4">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
            <flux:heading size="lg">Tests from this note</flux:heading>
            <flux:subheading>Tests use a saved snapshot of the note content.</flux:subheading>
        </div>
        <flux:button :href="$createUrl" wire:navigate variant="primary">Generate test</flux:button>
    </div>

    @if ($quizzes->isEmpty())
        <flux:card>
            <flux:text>No tests have been generated from this note yet.</flux:text>
        </flux:card>
    @else
        <div class="flex flex-col gap-3">
            @foreach ($quizzes as $quiz)
                <flux:card wire:key="source-quiz-{{ $quiz->id }}">
                    <a
                        href="{{ route('quiz.show', ['quiz' => $quiz->getKey()]) }}"
                        wire:navigate
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex flex-col gap-1">
                            <flux:heading>{{ $quiz->title }}</flux:heading>
                            <flux:text size="sm">{{ $quiz->questions_count }} questions</flux:text>
                        </div>
                        <flux:badge>{{ ucfirst($quiz->status->value) }}</flux:badge>
                    </a>
                </flux:card>
            @endforeach
        </div>
    @endif
</section>
