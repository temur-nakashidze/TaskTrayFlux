<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Jobs;

use App\Modules\Quiz\Enums\AttemptStatus;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Services\AnswerGrader;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GradeAttemptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public QuizAttempt $attempt) {}

    public function handle(AnswerGrader $grader): void
    {
        $this->attempt->refresh();
        $this->attempt->forceFill([
            'status' => AttemptStatus::Grading,
        ])->save();

        $grader->grade($this->attempt->fresh(['quiz.questions', 'answers.question']));

        $this->attempt->refresh();
        $this->attempt->forceFill([
            'status' => AttemptStatus::Graded,
        ])->save();
    }
}
