<?php

use App\Modules\Quiz\Actions\CreateQuiz;
use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Enums\AnswerReveal;
use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizSetting;
use App\Modules\Quiz\Services\MarkdownParser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $sourceAlias = '';

    #[Locked]
    public string $sourceId = '';

    public bool $compact = false;

    public bool $showModal = false;

    public string $mode = 'defaults';

    public string $quizTitle = '';

    /** @var array<string, mixed> */
    public array $settings = [];

    public function mount(Model $source, bool $compact = false): void
    {
        $this->authorize('create', Quiz::class);
        $this->compact = $compact;

        abort_unless($source instanceof QuizSource && $source->exists && $source->getKey() !== null, 404);

        $resolvedSource = app(CreateQuiz::class)->resolveSource(
            $this->authenticatedUser(),
            $source->getMorphClass(),
            $source->getKey(),
        );

        $this->sourceAlias = $resolvedSource->getMorphClass();
        $this->sourceId = (string) $resolvedSource->getKey();
        $this->quizTitle = $resolvedSource->quizSourceTitle();
        $this->settings = $this->defaultSettings();
    }

    public function openModal(): void
    {
        $this->resetValidation();
        $source = app(CreateQuiz::class)->resolveSource(
            $this->authenticatedUser(),
            $this->sourceAlias,
            $this->sourceId,
        );
        $this->quizTitle = $source->quizSourceTitle();
        $this->settings = $this->defaultSettings();
        $this->mode = 'defaults';
        $this->showModal = true;
    }

    public function updatedMode(): void
    {
        $this->resetValidation();
    }

    public function createQuiz(CreateQuiz $createQuiz): void
    {
        $user = $this->authenticatedUser();
        $source = $createQuiz->resolveSource($user, $this->sourceAlias, $this->sourceId);
        $mode = Validator::make(
            ['mode' => $this->mode],
            ['mode' => ['required', Rule::in(['defaults', 'custom'])]],
        )->validate()['mode'];
        $quizTitle = $mode === 'defaults' ? $source->quizSourceTitle() : $this->quizTitle;
        $settings = $mode === 'defaults' ? $this->defaultSettings() : $this->settings;
        $settings['section_ids'] = [];

        $validated = Validator::make([
            'quizTitle' => $quizTitle,
            'settings' => $settings,
        ], [
            'quizTitle' => ['required', 'string', 'max:255'],
            'settings' => [
                'required',
                'array:mcq_count,open_count,options_per_question,difficulty,section_ids,language,model,show_answers,timer_minutes,include_code_questions,extra_instructions',
            ],
            'settings.mcq_count' => ['required', 'integer', 'min:0', 'max:40'],
            'settings.open_count' => ['required', 'integer', 'min:0', 'max:20'],
            'settings.options_per_question' => ['required', 'integer', 'min:3', 'max:6'],
            'settings.difficulty' => ['required', Rule::in(array_column(Difficulty::cases(), 'value'))],
            'settings.section_ids' => ['present', 'array'],
            'settings.section_ids.*' => ['required', 'string', 'distinct'],
            'settings.language' => ['required', 'string', 'max:80'],
            'settings.model' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('quiz.models', []))),
            ],
            'settings.show_answers' => ['required', Rule::in(array_column(AnswerReveal::cases(), 'value'))],
            'settings.timer_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'settings.include_code_questions' => ['required', 'boolean'],
            'settings.extra_instructions' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $validated['settings']['mcq_count'] = (int) $validated['settings']['mcq_count'];
        $validated['settings']['open_count'] = (int) $validated['settings']['open_count'];
        $validated['settings']['options_per_question'] = (int) $validated['settings']['options_per_question'];
        $validated['settings']['include_code_questions'] = (bool) $validated['settings']['include_code_questions'];
        $validated['settings']['timer_minutes'] = $validated['settings']['timer_minutes'] === null
            ? null
            : (int) $validated['settings']['timer_minutes'];

        if ($validated['settings']['mcq_count'] + $validated['settings']['open_count'] < 1) {
            $this->addError('settings.mcq_count', 'At least one question must be requested.');

            return;
        }

        $markdown = $source->quizSourceMarkdown();

        if (trim($markdown) === '') {
            $this->addError('source', 'Add content to this note before generating a quiz.');

            return;
        }

        $cleanMarkdown = app(MarkdownParser::class)->parse($markdown)['clean_text'];

        if (mb_strlen($cleanMarkdown) > (int) config('quiz.max_chars', 24000)) {
            $this->addError('settings', 'This note is too long to generate a quiz.');

            return;
        }

        $quiz = $createQuiz->handle($user, [
            'title' => $validated['quizTitle'],
            'source_mode' => 'note',
            'source_alias' => $this->sourceAlias,
            'source_id' => $this->sourceId,
            'settings' => $validated['settings'],
        ]);

        $this->redirectRoute('quiz.show', ['quiz' => $quiz->getKey()]);
    }

    public function render(): View
    {
        $user = $this->authenticatedUser();
        $source = app(CreateQuiz::class)->resolveSource(
            $user,
            $this->sourceAlias,
            $this->sourceId,
        );
        $quizQuery = Quiz::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->withCount('questions')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
        $quizzes = $this->compact ? $quizQuery->limit(1)->get() : $quizQuery->get();

        return $this->view()->with([
            'quizzes' => $quizzes,
            'latestQuiz' => $quizzes->first(),
            'sourceTitle' => $source->quizSourceTitle(),
            'models' => (array) config('quiz.models', []),
            'difficulties' => Difficulty::cases(),
            'answerRevealOptions' => AnswerReveal::cases(),
        ]);
    }

    /** @return array<string, mixed> */
    private function defaultSettings(): array
    {
        $user = $this->authenticatedUser();
        $userDefaults = QuizSetting::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->first()
            ?->defaults;
        $settings = array_replace(
            (array) config('quiz.defaults', []),
            is_array($userDefaults) ? $userDefaults : [],
        );

        if (! is_string($settings['model'] ?? null) || $settings['model'] === '') {
            $configuredModel = config('quiz.default_model') ?? array_key_first((array) config('quiz.models', []));

            if (is_string($configuredModel)) {
                $settings['model'] = $configuredModel;
            }
        }

        return $settings;
    }

    private function authenticatedUser(): Authenticatable
    {
        $user = Auth::user();

        abort_unless($user instanceof Authenticatable, 403);

        return $user;
    }
};
?>

<div>
    @if ($compact)
        @if ($latestQuiz)
            <flux:button :href="route('quiz.show', ['quiz' => $latestQuiz->getKey()])" wire:navigate variant="filled" size="sm">
                View latest quiz
            </flux:button>
        @else
            <flux:button wire:click="openModal" variant="filled" size="sm">Generate quiz</flux:button>
        @endif
    @else
        <section class="flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <flux:heading size="lg">Quizzes from this note</flux:heading>
                    <flux:subheading>Quizzes use a saved snapshot of the note content.</flux:subheading>
                </div>
                <flux:button wire:click="openModal" variant="primary">Generate quiz</flux:button>
            </div>

            @if ($quizzes->isEmpty())
                <flux:card>
                    <flux:text>No quizzes have been generated from this note yet.</flux:text>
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
    @endif

    <flux:modal wire:model.self="showModal" class="max-w-3xl">
        <div class="flex max-h-[85dvh] flex-col gap-6">
            <div class="shrink-0">
                <flux:heading size="lg">Generate a quiz</flux:heading>
                <flux:subheading>From “{{ $sourceTitle }}”</flux:subheading>
            </div>

            <div class="flex min-h-0 flex-col gap-5 overflow-y-auto pr-1">
                <flux:radio.group wire:model.live="mode" variant="cards" class="grid gap-3 sm:grid-cols-2">
                    <flux:radio value="defaults" label="Use default settings" description="Generate with your saved quiz preferences." />
                    <flux:radio value="custom" label="Customize this quiz" description="Choose the title and generation settings." />
                </flux:radio.group>

                @if ($mode === 'defaults')
                    <flux:card>
                        <flux:text>
                            {{ $settings['mcq_count'] ?? 0 }} multiple-choice and
                            {{ $settings['open_count'] ?? 0 }} open questions ·
                            {{ ucfirst($settings['difficulty'] ?? 'mixed') }} difficulty ·
                            {{ $settings['language'] ?? 'English' }}
                        </flux:text>
                    </flux:card>
                @else
                    <flux:field>
                        <flux:label>Quiz title</flux:label>
                        <flux:input wire:model="quizTitle" maxlength="255" />
                        <flux:error name="quizTitle" />
                    </flux:field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>Multiple-choice questions</flux:label>
                            <flux:input type="number" min="0" max="40" wire:model="settings.mcq_count" />
                            <flux:error name="settings.mcq_count" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Open questions</flux:label>
                            <flux:input type="number" min="0" max="20" wire:model="settings.open_count" />
                            <flux:error name="settings.open_count" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Options per multiple-choice question</flux:label>
                            <flux:input type="number" min="3" max="6" wire:model="settings.options_per_question" />
                            <flux:error name="settings.options_per_question" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Difficulty</flux:label>
                            <flux:select wire:model="settings.difficulty">
                                @foreach ($difficulties as $difficulty)
                                    <flux:select.option value="{{ $difficulty->value }}">{{ ucfirst($difficulty->value) }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="settings.difficulty" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Language</flux:label>
                            <flux:input wire:model="settings.language" maxlength="80" />
                            <flux:error name="settings.language" />
                        </flux:field>
                        <flux:field>
                            <flux:label>AI model</flux:label>
                            <flux:select wire:model="settings.model">
                                @foreach ($models as $modelKey => $modelLabel)
                                    <flux:select.option value="{{ $modelKey }}">{{ $modelLabel }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="settings.model" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Show answers</flux:label>
                            <flux:select wire:model="settings.show_answers">
                                @foreach ($answerRevealOptions as $option)
                                    <flux:select.option value="{{ $option->value }}">{{ str_replace('_', ' ', ucfirst($option->value)) }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="settings.show_answers" />
                        </flux:field>
                        <flux:field>
                            <flux:label>Timer (minutes, optional)</flux:label>
                            <flux:input type="number" min="1" max="1440" wire:model="settings.timer_minutes" />
                            <flux:error name="settings.timer_minutes" />
                        </flux:field>
                    </div>

                    <flux:field>
                        <flux:checkbox wire:model="settings.include_code_questions" label="Include code questions" />
                        <flux:error name="settings.include_code_questions" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Extra instructions</flux:label>
                        <flux:textarea wire:model="settings.extra_instructions" rows="3" maxlength="500" />
                        <flux:error name="settings.extra_instructions" />
                    </flux:field>
                @endif

                <flux:error name="settings" />
                <flux:error name="source" />

                @if ($models === [])
                    <flux:text size="sm" class="text-amber-700 dark:text-amber-300">
                        Configure an allowed model in quiz.models before generating quizzes.
                    </flux:text>
                @endif
            </div>

            <div class="flex shrink-0 justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" wire:click="createQuiz" wire:loading.attr="disabled" :disabled="$models === []">
                    Generate quiz
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
