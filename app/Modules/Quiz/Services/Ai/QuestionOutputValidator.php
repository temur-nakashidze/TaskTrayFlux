<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services\Ai;

use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Enums\QuestionType;
use App\Modules\Quiz\Services\MarkdownParser;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class QuestionOutputValidator
{
    private const OPTION_KEYS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public function __construct(private MarkdownParser $markdownParser) {}

    /**
     * @param  array<string, mixed>  $output
     * @param  array<string, mixed>  $settings
     * @return list<GeneratedQuestion>
     *
     * @throws InvalidGeneratedQuizException
     */
    public function validate(array $output, string $sourceMarkdown, array $settings): array
    {
        try {
            $validated = Validator::make($output, [
                'questions' => ['required', 'array'],
                'questions.*' => [
                    'required',
                    'array:type,difficulty,text,options,correct_key,reference_answer,rubric,explanation,source_heading,source_quote',
                ],
                'questions.*.type' => ['required', 'string', Rule::in(
                    array_map(static fn (QuestionType $type): string => $type->value, QuestionType::cases()),
                )],
                'questions.*.difficulty' => ['required', 'string', Rule::in([
                    Difficulty::Easy->value,
                    Difficulty::Medium->value,
                    Difficulty::Hard->value,
                ])],
                'questions.*.text' => ['required', 'string'],
                'questions.*.options' => ['present', 'array'],
                'questions.*.options.*' => ['required', 'array:key,text'],
                'questions.*.options.*.key' => ['required', 'string', Rule::in(self::OPTION_KEYS)],
                'questions.*.options.*.text' => ['required', 'string'],
                'questions.*.correct_key' => ['present', 'string'],
                'questions.*.reference_answer' => ['present', 'nullable', 'string'],
                'questions.*.rubric' => ['present', 'array'],
                'questions.*.rubric.*' => ['required', 'string'],
                'questions.*.explanation' => ['required', 'string'],
                'questions.*.source_heading' => ['required', 'string'],
                'questions.*.source_quote' => ['required', 'string'],
            ])->validate();
        } catch (ValidationException $exception) {
            $details = collect($exception->errors())->flatten()->implode(' ');

            throw new InvalidGeneratedQuizException('Generated question data is malformed. '.$details, $exception);
        }

        $questions = $validated['questions'];

        if (! array_is_list($questions)) {
            throw new InvalidGeneratedQuizException('Generated questions must be a list.');
        }

        $mcqCount = count(array_filter(
            $questions,
            static fn (array $question): bool => $question['type'] === QuestionType::Mcq->value,
        ));
        $openCount = count($questions) - $mcqCount;

        if ($mcqCount !== $settings['mcq_count'] || $openCount !== $settings['open_count']) {
            throw new InvalidGeneratedQuizException('Generated question counts do not match the requested settings.');
        }

        $normalizedSource = $this->normalizeText($sourceMarkdown);
        $sourceHeadings = array_map(
            fn (array $section): string => $this->normalizeText($section['heading']),
            $this->markdownParser->parse($sourceMarkdown)['sections'],
        );
        $seenQuestionTexts = [];
        $generatedQuestions = [];

        foreach ($questions as $question) {
            $questionText = trim($question['text']);
            $normalizedQuestionText = $this->normalizeText($questionText);

            if ($normalizedQuestionText === '' || in_array($normalizedQuestionText, $seenQuestionTexts, true)) {
                throw new InvalidGeneratedQuizException('Generated questions must have non-empty, unique text.');
            }

            $seenQuestionTexts[] = $normalizedQuestionText;

            $difficulty = Difficulty::from($question['difficulty']);

            if (
                $settings['difficulty'] !== Difficulty::Mixed->value
                && $question['difficulty'] !== $settings['difficulty']
            ) {
                throw new InvalidGeneratedQuizException('A generated question does not match the requested difficulty.');
            }

            if (! in_array($this->normalizeText($question['source_heading']), $sourceHeadings, true)) {
                throw new InvalidGeneratedQuizException('A generated question references a heading that is not in the source.');
            }

            if ($question['type'] === QuestionType::Mcq->value) {
                $generatedQuestions[] = $this->validateMcq($question, $difficulty, $settings, $sourceMarkdown);

                continue;
            }

            $generatedQuestions[] = $this->validateOpenQuestion($question, $difficulty, $sourceMarkdown);
        }

        return $generatedQuestions;
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  array<string, mixed>  $settings
     */
    private function validateMcq(
        array $question,
        Difficulty $difficulty,
        array $settings,
        string $sourceMarkdown,
    ): GeneratedQuestion {
        $options = $question['options'];

        if (! array_is_list($options)) {
            throw new InvalidGeneratedQuizException('Multiple-choice options must be a list.');
        }

        if (count($options) !== $settings['options_per_question']) {
            throw new InvalidGeneratedQuizException('A multiple-choice question has the wrong number of options.');
        }

        $optionKeys = array_column($options, 'key');

        if (count(array_unique($optionKeys)) !== count($optionKeys)) {
            throw new InvalidGeneratedQuizException('Multiple-choice option keys must be unique.');
        }

        if (! in_array($question['correct_key'], $optionKeys, true)) {
            throw new InvalidGeneratedQuizException('A multiple-choice question has no matching correct option.');
        }

        foreach ($options as $option) {
            if (preg_match('/\b(?:all|none)\s+of\s+the\s+above\b/i', $option['text']) === 1) {
                throw new InvalidGeneratedQuizException('Multiple-choice options cannot use "all/none of the above".');
            }
        }

        $correctKey = $question['correct_key'];
        shuffle($options);
        $correctKeyAfterShuffle = null;

        foreach ($options as $index => &$option) {
            $originalKey = $option['key'];
            $option['key'] = self::OPTION_KEYS[$index];

            if ($originalKey === $correctKey) {
                $correctKeyAfterShuffle = $option['key'];
            }
        }

        unset($option);

        return new GeneratedQuestion(
            QuestionType::Mcq,
            $difficulty,
            trim($question['text']),
            $options,
            $correctKeyAfterShuffle,
            null,
            [],
            trim($question['explanation']),
            trim($question['source_heading']),
            $this->validatedSourceQuote($question['source_quote'], $question['source_heading'], $sourceMarkdown),
        );
    }

    /**
     * @param  array<string, mixed>  $question
     */
    private function validateOpenQuestion(
        array $question,
        Difficulty $difficulty,
        string $sourceMarkdown,
    ): GeneratedQuestion {
        if (
            ! array_is_list($question['options'])
            || $question['options'] !== []
            || $question['correct_key'] !== ''
        ) {
            throw new InvalidGeneratedQuizException('Open questions cannot have multiple-choice options or a correct key.');
        }

        if (trim($question['reference_answer']) === '') {
            throw new InvalidGeneratedQuizException('Open questions must include a reference answer.');
        }

        if (
            ! array_is_list($question['rubric'])
            || count($question['rubric']) < 2
            || count($question['rubric']) > 5
        ) {
            throw new InvalidGeneratedQuizException('Open question rubrics must contain 2 to 5 key points.');
        }

        return new GeneratedQuestion(
            QuestionType::Open,
            $difficulty,
            trim($question['text']),
            [],
            null,
            trim($question['reference_answer']),
            array_map('trim', $question['rubric']),
            trim($question['explanation']),
            trim($question['source_heading']),
            $this->validatedSourceQuote($question['source_quote'], $question['source_heading'], $sourceMarkdown),
        );
    }

    private function validatedSourceQuote(string $quote, string $sourceHeading, string $sourceMarkdown): ?string
    {
        if (
            trim($quote) === ''
            || ! str_contains($this->normalizeText($sourceMarkdown), $this->normalizeText($quote))
        ) {
            Log::warning('Generated question source quote is not present in the note; the quote was removed.', [
                'source_heading' => $sourceHeading,
            ]);

            return null;
        }

        return trim($quote);
    }

    private function normalizeText(string $text): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);

        return mb_strtolower($normalized);
    }
}
