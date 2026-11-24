<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services\Ai;

use App\Modules\Quiz\Contracts\QuizGenerator as QuizGeneratorContract;
use App\Modules\Quiz\Services\MarkdownParser;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator as LaravelValidator;
use InvalidArgumentException;
use Laravel\Ai\Responses\StructuredAgentResponse;

final class QuizGenerator implements QuizGeneratorContract
{
    private const MAX_ATTEMPTS = 2;

    public function __construct(
        private QuestionOutputValidator $questionOutputValidator,
        private MarkdownParser $markdownParser,
    ) {}

    /**
     * @param  array<string, mixed>  $settings
     * @return list<GeneratedQuestion>
     */
    public function generate(string $markdown, array $settings): array
    {
        $validatedSettings = $this->validateSettings($settings);
        $sourceMarkdown = $this->selectContent($markdown, $validatedSettings['section_ids']);

        if (trim($sourceMarkdown) === '') {
            throw new InvalidArgumentException('The selected Markdown source is empty.');
        }

        if (Str::length($sourceMarkdown) > (int) config('quiz.max_chars', 24000)) {
            throw new InvalidArgumentException('The selected Markdown exceeds the maximum length. Choose fewer sections.');
        }

        $agent = new QuizGenerationAgent;
        $previousValidationError = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $response = $agent->prompt(
                $agent->promptFor($sourceMarkdown, $validatedSettings, $previousValidationError),
                model: $validatedSettings['model'],
                timeout: 120,
            );

            if (! $response instanceof StructuredAgentResponse) {
                throw new InvalidGeneratedQuizException('The AI provider did not return structured quiz data.');
            }

            try {
                return $this->questionOutputValidator->validate(
                    $response->toArray(),
                    $sourceMarkdown,
                    $validatedSettings,
                );
            } catch (InvalidGeneratedQuizException $exception) {
                $previousValidationError = $exception->getMessage();
            }
        }

        throw new InvalidGeneratedQuizException(
            'The AI provider returned invalid quiz data after two attempts: '.$previousValidationError,
        );
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{
     *     mcq_count: int,
     *     open_count: int,
     *     options_per_question: int,
     *     difficulty: string,
     *     section_ids: list<string>,
     *     language: string,
     *     model: string,
     *     include_code_questions: bool,
     *     extra_instructions: ?string
     * }
     */
    private function validateSettings(array $settings): array
    {
        $models = (array) config('quiz.models', []);
        $model = $settings['model'] ?? config('quiz.default_model');

        if (! is_string($model) || $model === '') {
            throw new InvalidArgumentException('Configure a default AI model in quiz.models before generating questions.');
        }

        $settings = array_replace(config('quiz.defaults', []), $settings, [
            'model' => $model,
        ]);

        $validator = Validator::make($settings, [
            'mcq_count' => ['required', 'integer', 'min:0', 'max:40'],
            'open_count' => ['required', 'integer', 'min:0', 'max:20'],
            'options_per_question' => ['required', 'integer', 'min:3', 'max:6'],
            'difficulty' => ['required', 'string', Rule::in(['easy', 'medium', 'hard', 'mixed'])],
            'section_ids' => ['present', 'array'],
            'section_ids.*' => ['required', 'string', 'distinct'],
            'language' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', Rule::in(array_keys($models))],
            'include_code_questions' => ['required', 'boolean'],
            'extra_instructions' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(static function (LaravelValidator $validator): void {
            $mcqCount = $validator->getData()['mcq_count'] ?? null;
            $openCount = $validator->getData()['open_count'] ?? null;

            if (
                is_numeric($mcqCount)
                && is_numeric($openCount)
                && (int) $mcqCount + (int) $openCount < 1
            ) {
                $validator->errors()->add('mcq_count', 'At least one question must be requested.');
            }
        });

        $validated = $validator->validate();

        if (! array_is_list($validated['section_ids'])) {
            throw ValidationException::withMessages([
                'section_ids' => 'Selected sections must be provided as a list of section identifiers.',
            ]);
        }

        return [
            'mcq_count' => (int) $validated['mcq_count'],
            'open_count' => (int) $validated['open_count'],
            'options_per_question' => (int) $validated['options_per_question'],
            'difficulty' => $validated['difficulty'],
            'section_ids' => $validated['section_ids'],
            'language' => $validated['language'],
            'model' => $validated['model'],
            'include_code_questions' => (bool) $validated['include_code_questions'],
            'extra_instructions' => $validated['extra_instructions'] ?? null,
        ];
    }

    /**
     * @param  list<string>  $sectionIds
     */
    private function selectContent(string $markdown, array $sectionIds): string
    {
        $parsed = $this->markdownParser->parse($markdown);

        if ($sectionIds === []) {
            return $parsed['clean_text'];
        }

        $sections = Arr::keyBy($parsed['sections'], 'id');
        $selectedContent = [];

        foreach ($sectionIds as $sectionId) {
            if (! isset($sections[$sectionId])) {
                throw new InvalidArgumentException('A selected section does not exist in the source Markdown.');
            }

            $section = $sections[$sectionId];
            $selectedContent[] = str_repeat('#', $section['level']).' '.$section['heading']."\n\n".$section['content'];
        }

        return implode("\n\n", $selectedContent);
    }
}
