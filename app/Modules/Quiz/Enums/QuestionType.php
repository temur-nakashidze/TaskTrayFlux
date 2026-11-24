<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Enums;

enum QuestionType: string
{
    case Mcq = 'mcq';
    case Open = 'open';
}
