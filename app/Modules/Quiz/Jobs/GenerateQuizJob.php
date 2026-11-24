<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Jobs;

use App\Modules\Quiz\Contracts\QuizGenerator;
use App\Modules\Quiz\Enums\QuizStatus;
use App\Modules\Quiz\Models\Quiz;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class GenerateQuizJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public Quiz $quiz) {}

    public function handle(QuizGenerator $generator): void
    {
        $this->quiz->forceFill([
            'status' => QuizStatus::Generating,
            'error_message' => null,
        ])->save();

        $questions = $generator->generate($this->quiz->source_content, $this->quiz->settings);

        DB::transaction(function () use ($questions): void {
            $this->quiz->questions()->delete();

            foreach ($questions as $position => $question) {
                $this->quiz->questions()->create([
                    ...$question->toArray(),
                    'position' => $position + 1,
                ]);
            }

            $this->quiz->forceFill([
                'status' => QuizStatus::Ready,
                'error_message' => null,
                'model' => $this->quiz->settings['model'],
            ])->save();
        });
    }

    public function failed(?Throwable $exception): void
    {
        Quiz::query()
            ->whereKey($this->quiz->getKey())
            ->update([
                'status' => QuizStatus::Failed->value,
                'error_message' => Str::limit(
                    $exception?->getMessage() ?: 'Question generation failed.',
                    1000,
                ),
            ]);
    }
}
