<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Enums;

enum AnswerReveal: string
{
    case AfterEach = 'after_each';
    case AfterSubmit = 'after_submit';
    case Manual = 'manual';
}
