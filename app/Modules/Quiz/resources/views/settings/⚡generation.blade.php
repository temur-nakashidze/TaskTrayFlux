<?php

use App\Modules\Quiz\Enums\AnswerReveal;
use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizSetting;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    /**
     * @var array<string, mixed>
     */
    public array $settings = [];

    public function mount(): void
    {
        $this->authorize('create', Quiz::class);
        $this->settings = $this->defaultSettings();
    }

    public function saveDefaults(): void
    {
        $this->settings['section_ids'] ??= [];

        $validated = $this->validate([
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

        $this->settings = $validated['settings'];

        $user = $this->authenticatedUser();
        QuizSetting::query()->updateOrCreate(
            ['user_id' => $user->getAuthIdentifier()],
            ['defaults' => $this->settings],
        );
    }

    public function render(): View
    {
        return $this->view()
            ->with([
                'models' => (array) config('quiz.models', []),
                'difficulties' => Difficulty::cases(),
                'answerRevealOptions' => AnswerReveal::cases(),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => 'Default generation settings',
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

    private function authenticatedUser(): Authenticatable
    {
        $user = Auth::user();

        abort_unless($user instanceof Authenticatable, 403);

        return $user;
    }
};
?>

<main class="mx-auto flex w-full max-w-4xl flex-col gap-8">
    <header class="flex flex-col gap-2">
        <flux:heading size="xl">Default generation settings</flux:heading>
        <flux:subheading>These defaults will be reused whenever you create a new test.</flux:subheading>
    </header>

    <flux:card class="flex flex-col gap-6">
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
                    @foreach ($models as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="settings.model" />
            </flux:field>

            <flux:field>
                <flux:label>Reveal answers</flux:label>
                <flux:select wire:model="settings.show_answers">
                    @foreach ($answerRevealOptions as $option)
                        <flux:select.option value="{{ $option->value }}">{{ ucfirst(str_replace('_', ' ', $option->value)) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="settings.show_answers" />
            </flux:field>

            <flux:field>
                <flux:label>Timer (minutes)</flux:label>
                <flux:input type="number" min="1" max="1440" wire:model="settings.timer_minutes" />
                <flux:error name="settings.timer_minutes" />
            </flux:field>
        </div>

        <flux:field>
            <label class="flex items-center gap-3">
                <input type="checkbox" wire:model="settings.include_code_questions" class="rounded border-zinc-300 text-blue-600 focus:ring-blue-500" />
                <span>Include code-output questions</span>
            </label>
            <flux:error name="settings.include_code_questions" />
        </flux:field>

        <flux:field>
            <flux:label>Extra instructions</flux:label>
            <flux:textarea wire:model="settings.extra_instructions" rows="4" placeholder="Add any custom requirements for the AI generator" />
            <flux:error name="settings.extra_instructions" />
        </flux:field>

        <div class="flex flex-wrap gap-3">
            <flux:button type="button" variant="primary" wire:click="saveDefaults">Save defaults</flux:button>
            <flux:button :href="route('quiz.create')" wire:navigate variant="ghost">Back to creation</flux:button>
        </div>
    </flux:card>
</main>
