<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Contracts;

use App\Modules\Quiz\Services\Ai\GeneratedQuestion;

interface QuizGenerator
{
    /**
     * @param  array<string, mixed>  $settings
     * @return list<GeneratedQuestion>
     */
    public function generate(string $markdown, array $settings): array;
}
