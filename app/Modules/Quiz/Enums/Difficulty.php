<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Enums;

enum Difficulty: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';
    case Mixed = 'mixed';
}
