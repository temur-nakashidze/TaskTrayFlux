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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $step = 'source';

    public string $sourceMode = 'note';

    public string $sourceSearch = '';

    public string $selectedSourceToken = '';

    public bool $sourceLocked = false;

    public string $sourceTitle = '';

    public string $sourceContent = '';

    public string $quizTitle = '';

    #[Locked]
    public ?int $folderId = null;

    public ?TemporaryUploadedFile $upload = null;

    /**
     * @var array<string, mixed>
     */
    public array $settings = [];

    public bool $selectSections = false;

    /**
     * @var list<string>
     */
    public array $selectedSectionIds = [];

    public function mount(): void
    {
        $this->authorize('create', Quiz::class);
        $this->settings = $this->defaultSettings();
        $this->prefillSettingsFromQuery();
        $this->selectedSectionIds = array_values((array) ($this->settings['section_ids'] ?? []));
        $this->selectSections = $this->selectedSectionIds !== [];
        $topic = request()->query('topic') ?? request()->query('folder');

        if ($topic !== null) {
            abort_unless(is_string($topic) && ctype_digit($topic), 404);

            $folderId = Auth::user()->quizFolders()->whereKey($topic)->value('id');
            abort_if($folderId === null, 404);

            $this->folderId = (int) $folderId;
        }

        $source = request()->query('source');

        if ($source === null) {
            return;
        }

        abort_unless(is_string($source) && str_contains($source, ':'), 404);
        $this->selectedSourceToken = $source;
        $this->sourceMode = 'note';
        $this->selectSourceFromToken();
        $this->sourceLocked = true;
        $this->step = 'settings';
    }

    public function setSourceMode(string $mode): void
    {
        if (! in_array($mode, ['note', 'markdown'], true)) {
            abort(404);
        }

        $this->sourceMode = $mode;
        $this->resetValidation();
    }

    public function selectSourceFromToken(): void
    {
        [$alias, $id] = array_pad(explode(':', $this->selectedSourceToken, 2), 2, '');

        abort_unless($alias !== '' && $id !== '', 404);

        $source = app(CreateQuiz::class)->resolveSource($this->authenticatedUser(), $alias, $id);
        $this->sourceTitle = $source->quizSourceTitle();
        $this->sourceContent = $source->quizSourceMarkdown();
        $this->quizTitle = $this->quizTitle !== '' ? $this->quizTitle : $this->sourceTitle;
        $this->sourceMode = 'note';
        $this->syncSelectedSections();
        $this->step = 'settings';
    }

    public function continueToSettings(): void
    {
        if ($this->sourceMode === 'note') {
            $this->validate([
                'selectedSourceToken' => ['required', 'string'],
            ]);

            $this->selectSourceFromToken();
        } else {
            if ($this->upload instanceof TemporaryUploadedFile && $this->sourceTitle === '') {
                $this->sourceTitle = pathinfo($this->upload->getClientOriginalName(), PATHINFO_FILENAME);
            }

            if ($this->sourceTitle === '') {
                $this->sourceTitle = $this->firstHeading($this->sourceContent);
            }

            $this->validate([
                'sourceTitle' => ['required', 'string', 'max:255'],
                'sourceContent' => ['nullable', 'string', 'required_without:upload'],
                'upload' => [
                    'nullable',
                    'file',
                    'mimes:md,txt',
                    'extensions:md,txt',
                    'max:1024',
                    'required_without:sourceContent',
                ],
            ]);

            if ($this->upload instanceof TemporaryUploadedFile) {
                $this->sourceContent = $this->upload->getContent();
            }

            if (trim($this->sourceContent) === '') {
                $this->addError('sourceContent', 'Markdown content is required.');

                return;
            }

            if ($this->sourceTitle === '') {
                $this->sourceTitle = $this->firstHeading($this->sourceContent);
            }

            if ($this->sourceTitle === '') {
                $this->addError('sourceTitle', 'Add a title or a Markdown heading.');

                return;
            }
        }

        if ($this->quizTitle === '') {
            $this->quizTitle = $this->sourceTitle;
        }

        $this->step = 'settings';
        $this->resetValidation();
    }

    public function changeSource(): void
    {
        $this->sourceLocked = false;
        $this->selectedSourceToken = '';
        $this->sourceTitle = '';
        $this->sourceContent = '';
        $this->quizTitle = '';
        $this->step = 'source';
        $this->resetValidation();
    }

    public function toggleSection(string $sectionId): void
    {
        $sectionIds = array_column($this->sectionsForCurrentSource(), 'id');

        abort_unless(in_array($sectionId, $sectionIds, true), 404);

        if (! $this->selectSections) {
            $this->selectedSectionIds = $sectionIds;
            $this->selectSections = true;
        }

        if (in_array($sectionId, $this->selectedSectionIds, true)) {
            $this->selectedSectionIds = array_values(array_diff($this->selectedSectionIds, [$sectionId]));
        } else {
            $this->selectedSectionIds[] = $sectionId;
        }
    }

    public function createQuiz(CreateQuiz $createQuiz): void
    {
        abort_unless($this->step === 'settings', 409);

        $sections = $this->sectionsForCurrentSource();
        $sectionIds = array_column($sections, 'id');

        if ($this->selectSections && $this->selectedSectionIds === []) {
            $this->addError('settings.section_ids', 'Choose at least one section or use all sections.');

            return;
        }

        $this->settings['section_ids'] = $this->selectSections
            ? array_values($this->selectedSectionIds)
            : [];

        $validated = $this->validate([
            'quizTitle' => ['required', 'string', 'max:255'],
            'settings.mcq_count' => ['required', 'integer', 'min:0', 'max:40'],
            'settings.open_count' => ['required', 'integer', 'min:0', 'max:20'],
            'settings.options_per_question' => ['required', 'integer', 'min:3', 'max:6'],
            'settings.difficulty' => ['required', Rule::in(array_column(Difficulty::cases(), 'value'))],
            'settings.section_ids' => ['present', 'array'],
            'settings.section_ids.*' => ['required', 'string', 'distinct', Rule::in($sectionIds)],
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
        ]);

        $validated['settings']['mcq_count'] = (int) $validated['settings']['mcq_count'];
        $validated['settings']['open_count'] = (int) $validated['settings']['open_count'];
        $validated['settings']['options_per_question'] = (int) $validated['settings']['options_per_question'];
        $validated['settings']['include_code_questions'] = (bool) $validated['settings']['include_code_questions'];
        $validated['settings']['timer_minutes'] = $validated['settings']['timer_minutes'] === null
            ? null
            : (int) $validated['settings']['timer_minutes'];

        if ((int) $validated['settings']['mcq_count'] + (int) $validated['settings']['open_count'] < 1) {
            $this->addError('settings.mcq_count', 'At least one question must be requested.');

            return;
        }

        if (Str::length($this->selectedMarkdown($sections)) > (int) config('quiz.max_chars', 24000)) {
            $this->addError('settings.section_ids', 'The selected content is too long. Choose fewer sections.');

            return;
        }

        $source = $this->sourceMode === 'note'
            ? $this->sourceTokenAttributes()
            : [
                'source_title' => $this->sourceTitle,
                'source_content' => $this->sourceContent,
            ];

        $quiz = $createQuiz->handle($this->authenticatedUser(), [
            'title' => $validated['quizTitle'],
            'folder_id' => $this->folderId,
            'source_mode' => $this->sourceMode,
            ...$source,
            'settings' => $validated['settings'],
        ]);

        $this->redirectRoute('quiz.show', ['quiz' => $quiz->getKey()]);
    }

    public function render(): View
    {
        $source = $this->selectedSource();
        $sourceTitle = $source?->quizSourceTitle() ?? $this->sourceTitle;
        $sourceContent = $source?->quizSourceMarkdown() ?? $this->sourceContent;

        return $this->view()
            ->with([
                'sourceOptions' => $this->sourceMode === 'note' && $this->step === 'source'
                    ? app(CreateQuiz::class)->searchSources($this->authenticatedUser(), $this->sourceSearch)
                    : [],
                'sourceTitle' => $sourceTitle,
                'sections' => $sourceContent === ''
                    ? []
                    : app(MarkdownParser::class)->parse($sourceContent)['sections'],
                'models' => (array) config('quiz.models', []),
                'difficulties' => Difficulty::cases(),
                'answerRevealOptions' => AnswerReveal::cases(),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => 'Create a quiz',
            ]);
    }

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

    private function prefillSettingsFromQuery(): void
    {
        $requestedSettings = request()->query('settings');

        if (! is_array($requestedSettings)) {
            return;
        }

        $requestedSettings['section_ids'] ??= [];

        $validated = Validator::make(['settings' => $requestedSettings], [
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

        $this->settings = array_replace($this->settings, $validated['settings']);
    }

    private function syncSelectedSections(): void
    {
        $sectionIds = array_column($this->sectionsForCurrentSource(), 'id');
        $this->selectedSectionIds = array_values(array_intersect($this->selectedSectionIds, $sectionIds));
        $this->settings['section_ids'] = $this->selectedSectionIds;
        $this->selectSections = $this->selectedSectionIds !== [];
    }

    private function authenticatedUser(): Authenticatable
    {
        $user = Auth::user();

        abort_unless($user instanceof Authenticatable, 403);

        return $user;
    }

    private function selectedSource(): ?QuizSource
    {
        if ($this->sourceMode !== 'note' || $this->selectedSourceToken === '') {
            return null;
        }

        [$alias, $id] = array_pad(explode(':', $this->selectedSourceToken, 2), 2, '');

        if ($alias === '' || $id === '') {
            return null;
        }

        return app(CreateQuiz::class)->resolveSource($this->authenticatedUser(), $alias, $id);
    }

    /**
     * @return array{source_alias: string, source_id: string}
     */
    private function sourceTokenAttributes(): array
    {
        [$alias, $id] = array_pad(explode(':', $this->selectedSourceToken, 2), 2, '');

        return [
            'source_alias' => $alias,
            'source_id' => $id,
        ];
    }

    /**
     * @return list<array{id: string, heading: string, level: int, content: string}>
     */
    private function sectionsForCurrentSource(): array
    {
        $markdown = $this->selectedSource()?->quizSourceMarkdown() ?? $this->sourceContent;

        if ($markdown === '') {
            return [];
        }

        return app(MarkdownParser::class)->parse($markdown)['sections'];
    }

    /**
     * @param  list<array{id: string, heading: string, level: int, content: string}>  $sections
     */
    private function selectedMarkdown(array $sections): string
    {
        $markdown = $this->selectedSource()?->quizSourceMarkdown() ?? $this->sourceContent;
        $parsed = app(MarkdownParser::class)->parse($markdown);

        if (! $this->selectSections) {
            return $parsed['clean_text'];
        }

        $sectionsById = collect($sections)->keyBy('id');
        $selected = [];

        foreach ($this->selectedSectionIds as $sectionId) {
            $section = $sectionsById->get($sectionId);

            if ($section === null) {
                continue;
            }

            $selected[] = str_repeat('#', $section['level']).' '.$section['heading']."\n\n".$section['content'];
        }

        return implode("\n\n", $selected);
    }

    private function firstHeading(string $markdown): string
    {
        return app(MarkdownParser::class)->parse($markdown)['sections'][0]['heading'] ?? '';
    }
};
?>

<main class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <header class="flex flex-col gap-2">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-2">
                <flux:heading size="xl">Create a quiz</flux:heading>
                <flux:subheading>Choose a source, then configure the questions to generate.</flux:subheading>
            </div>
            <flux:button :href="route('quiz.settings')" wire:navigate variant="ghost">Default settings</flux:button>
        </div>
    </header>

    @if ($step === 'source')
        <flux:card class="flex flex-col gap-6">
            <flux:heading size="lg">Choose a source</flux:heading>

            @if (! $sourceLocked)
                <div class="flex flex-wrap gap-3">
                    <flux:button
                        type="button"
                        :variant="$sourceMode === 'note' ? 'primary' : 'ghost'"
                        wire:click="setSourceMode('note')"
                    >Existing note</flux:button>
                    <flux:button
                        type="button"
                        :variant="$sourceMode === 'markdown' ? 'primary' : 'ghost'"
                        wire:click="setSourceMode('markdown')"
                    >Markdown directly</flux:button>
                </div>
            @endif

            @if ($sourceMode === 'note')
                @if ($sourceLocked)
                    <flux:callout>
                        <flux:callout.text>Using the selected note: {{ $sourceTitle }}</flux:callout.text>
                    </flux:callout>
                @else
                    <flux:field>
                        <flux:label>Search your notes</flux:label>
                        <flux:input wire:model.live.debounce.300ms="sourceSearch" placeholder="Search title or content" />
                        <flux:error name="selectedSourceToken" />
                    </flux:field>

                    <flux:field>
                        <flux:label>Note</flux:label>
                        <flux:select wire:model="selectedSourceToken">
                            <flux:select.option value="">Choose a note</flux:select.option>
                            @foreach ($sourceOptions as $sourceOption)
                                <flux:select.option value="{{ $sourceOption['alias'].':'.$sourceOption['id'] }}">
                                    {{ $sourceOption['title'] }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                        @if ($sourceOptions === [])
                            <flux:text size="sm" class="text-zinc-500">No matching notes were found.</flux:text>
                        @endif
                    </flux:field>
                @endif
            @else
                <flux:field>
                    <flux:label>Quiz title</flux:label>
                    <flux:input wire:model="quizTitle" maxlength="255" />
                    <flux:error name="quizTitle" />
                </flux:field>

                <flux:field>
                    <flux:label>Source title</flux:label>
                    <flux:input wire:model="sourceTitle" maxlength="255" />
                    <flux:error name="sourceTitle" />
                </flux:field>

                <flux:field>
                    <flux:label>Paste Markdown</flux:label>
                    <flux:textarea wire:model="sourceContent" rows="10" placeholder="# Lesson title" />
                    <flux:error name="sourceContent" />
                </flux:field>

                <flux:field>
                    <flux:label>Or upload a Markdown file</flux:label>
                    <input type="file" wire:model="upload" accept=".md,.txt,text/markdown,text/plain" />
                    <flux:error name="upload" />
                    <flux:text size="sm" class="text-zinc-500">Markdown or plain-text files up to 1 MB.</flux:text>
                </flux:field>
            @endif

            <div class="flex flex-wrap gap-3">
                @if ($sourceMode === 'note' && ! $sourceLocked)
                    <flux:button type="button" variant="primary" wire:click="continueToSettings">
                        Select note
                    </flux:button>
                @else
                    <flux:button type="button" variant="primary" wire:click="continueToSettings">
                        Continue to settings
                    </flux:button>
                @endif
            </div>
        </flux:card>
    @else
        <flux:card class="flex flex-col gap-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <flux:heading size="lg">Generation settings</flux:heading>
                    <flux:text>Source: {{ $sourceTitle }}</flux:text>
                </div>
                <flux:button type="button" variant="ghost" wire:click="changeSource">Change source</flux:button>
            </div>

            <flux:field>
                <flux:label>Quiz title</flux:label>
                <flux:input wire:model="quizTitle" maxlength="255" />
                <flux:error name="quizTitle" />
            </flux:field>

            @if ($sections !== [])
                <fieldset class="flex flex-col gap-3">
                    <legend class="font-medium text-zinc-900 dark:text-zinc-100">Sections to cover</legend>
                    <flux:text size="sm" class="text-zinc-500">All sections are used unless you choose specific sections.</flux:text>
                    @foreach ($sections as $section)
                        <label wire:key="quiz-section-{{ $section['id'] }}" class="flex items-start gap-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                            <input
                                type="checkbox"
                                @checked(! $selectSections || in_array($section['id'], $selectedSectionIds, true))
                                wire:click="toggleSection('{{ $section['id'] }}')"
                                class="mt-1 rounded border-zinc-300 text-blue-600 focus:ring-blue-500"
                            />
                            <span class="text-zinc-800 dark:text-zinc-200">
                                {{ str_repeat('— ', $section['level'] - 1) }}{{ $section['heading'] }}
                            </span>
                        </label>
                    @endforeach
                </fieldset>
            @endif

            <div class="grid gap-6 sm:grid-cols-2">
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
                        <flux:select.option value="">Choose a configured model</flux:select.option>
                        @foreach ($models as $modelKey => $modelLabel)
                            <flux:select.option value="{{ $modelKey }}">{{ $modelLabel }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="settings.model" />
                    @if ($models === [])
                        <flux:text size="sm" class="text-amber-700 dark:text-amber-300">Configure an allowed model in quiz.models before generating quizzes.</flux:text>
                    @endif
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

            <flux:error name="settings.section_ids" />
            <flux:error name="settings" />

            <div>
                <flux:button type="button" variant="primary" wire:click="createQuiz">
                    Generate quiz
                </flux:button>
            </div>
        </flux:card>
    @endif
</main>
