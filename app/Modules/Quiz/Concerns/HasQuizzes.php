<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Concerns;

use App\Modules\Quiz\Models\Quiz;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasQuizzes
{
    public function quizzes(): MorphMany
    {
        return $this->morphMany(Quiz::class, 'source');
    }

    public static function bootHasQuizzes(): void
    {
        static::forceDeleted(static function (Model $source): void {
            $source->quizzes()->update([
                'source_type' => null,
                'source_id' => null,
            ]);
        });
    }
}
