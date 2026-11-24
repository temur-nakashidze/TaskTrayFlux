<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services\Ai;

use App\Modules\Quiz\Enums\Difficulty;
use App\Modules\Quiz\Enums\QuestionType;

final readonly class GeneratedQuestion
{
    /**
     * @param  list<array{key: string, text: string}>  $options
     * @param  list<string>  $rubric
     */
    public function __construct(
        public QuestionType $type,
        public Difficulty $difficulty,
        public string $text,
        public array $options,
        public ?string $correctKey,
        public ?string $referenceAnswer,
        public array $rubric,
        public string $explanation,
        public string $sourceHeading,
        public ?string $sourceQuote,
    ) {}

    /**
     * @return array{
     *     type: string,
     *     difficulty: string,
     *     text: string,
     *     options: list<array{key: string, text: string}>,
     *     correct_key: ?string,
     *     reference_answer: ?string,
     *     rubric: list<string>,
     *     explanation: string,
     *     source_heading: string,
     *     source_quote: ?string
     * }
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'difficulty' => $this->difficulty->value,
            'text' => $this->text,
            'options' => $this->options,
            'correct_key' => $this->correctKey,
            'reference_answer' => $this->referenceAnswer,
            'rubric' => $this->rubric,
            'explanation' => $this->explanation,
            'source_heading' => $this->sourceHeading,
            'source_quote' => $this->sourceQuote,
        ];
    }
}
