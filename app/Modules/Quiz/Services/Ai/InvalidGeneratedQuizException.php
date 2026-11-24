<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services\Ai;

use RuntimeException;
use Throwable;

final class InvalidGeneratedQuizException extends RuntimeException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
