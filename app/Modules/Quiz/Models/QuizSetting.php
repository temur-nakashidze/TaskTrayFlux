<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Models;

use App\Modules\Quiz\Factories\QuizSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @use HasFactory<QuizSettingFactory> */
#[Fillable(['user_id', 'defaults'])]
#[UseFactory(QuizSettingFactory::class)]
class QuizSetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'defaults' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo((string) config('auth.providers.users.model'));
    }

    protected static function booted(): void
    {
        static::creating(static function (self $setting): void {
            if ($setting->getAttribute('defaults') === null) {
                $setting->setAttribute('defaults', config('quiz.defaults', []));
            }
        });
    }
}
