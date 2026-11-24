<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Enums;

enum QuizStatus: string
{
    case Pending = 'pending';
    case Generating = 'generating';
    case Ready = 'ready';
    case Failed = 'failed';
}
