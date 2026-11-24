<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Contracts;

interface QuizSource
{
    public function quizSourceTitle(): string;

    public function quizSourceMarkdown(): string;

    public function quizSourceUrl(): string;
}
