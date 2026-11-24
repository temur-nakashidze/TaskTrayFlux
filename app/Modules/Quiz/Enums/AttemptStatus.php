<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Enums;

enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Grading = 'grading';
    case Graded = 'graded';
}
