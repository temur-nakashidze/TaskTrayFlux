<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services;

use App\Modules\Quiz\Enums\QuestionType;
use App\Modules\Quiz\Models\QuizAttempt;
use Illuminate\Support\Str;

final class AnswerGrader
{
    public function grade(QuizAttempt $attempt): void
    {
        $questions = $attempt->quiz()->with('questions')->firstOrFail()->questions()->orderBy('position')->get();
        $attempt->load('answers.question');

        $earnedPoints = 0.0;
        $mcqCorrect = 0;
        $mcqTotal = 0;
        $totalQuestions = $questions->count();

        foreach ($questions as $question) {
            $answer = $attempt->answers()->firstOrNew(['question_id' => $question->getKey()]);

            if ($question->type === QuestionType::Mcq) {
                $mcqTotal++;
                $isCorrect = $answer->selected_key === $question->correct_key;
                if ($isCorrect) {
                    $mcqCorrect++;
                    $earnedPoints += 1.0;
                }

                $answer->forceFill([
                    'is_correct' => $isCorrect,
                    'score' => $isCorrect ? 1.0 : 0.0,
                    'feedback' => $isCorrect
                        ? 'Correct.'
                        : 'The correct answer was '.($question->correct_key ?? 'n/a').'.',
                    'missing_points' => $isCorrect ? [] : [$question->correct_key ?? 'Correct answer'],
                ])->save();

                continue;
            }

            $userAnswer = trim((string) ($answer->answer_text ?? ''));
            $reference = trim((string) ($question->reference_answer ?? ''));
            [$score, $feedback, $missingPoints] = $this->gradeOpenAnswer($userAnswer, $reference, $question->rubric ?? []);
            $earnedPoints += $score / 10;

            $answer->forceFill([
                'is_correct' => $score >= 5.0,
                'score' => (float) $score,
                'feedback' => $feedback,
                'missing_points' => $missingPoints,
            ])->save();
        }

        $scorePercent = $totalQuestions > 0 ? round(($earnedPoints / $totalQuestions) * 100, 2) : 0.0;

        $attempt->forceFill([
            'score_percent' => $scorePercent,
            'mcq_correct' => $mcqCorrect,
            'mcq_total' => $mcqTotal,
        ])->save();
    }

    /**
     * @param  list<string>  $rubric
     * @return array{0: float, 1: string, 2: list<string>}
     */
    private function gradeOpenAnswer(string $answer, string $reference, array $rubric): array
    {
        if ($answer === '') {
            return [0.0, 'No answer provided.', $rubric !== [] ? $rubric : ['Provide a more complete answer.']];
        }

        $normalizedAnswer = $this->normalizeText($answer);
        $normalizedReference = $this->normalizeText($reference);

        $answerWords = array_filter(preg_split('/\s+/', $normalizedAnswer) ?: []);
        $referenceWords = array_filter(preg_split('/\s+/', $normalizedReference) ?: []);
        $referenceWordSet = array_values(array_unique(array_filter($referenceWords, static fn (string $word): bool => $word !== '')));

        $matches = 0;
        foreach ($answerWords as $word) {
            if (in_array($word, $referenceWordSet, true)) {
                $matches++;
            }
        }

        $coverage = $referenceWordSet !== [] ? min(1.0, $matches / max(1, count($referenceWordSet))) : 0.0;
        similar_text($normalizedAnswer, $normalizedReference, $similarityPercent);
        $score = min(10.0, max(0.0, (($coverage * 0.7) + ($similarityPercent / 100 * 0.3)) * 10));
        $score = round($score, 1);

        if ($score >= 8.0) {
            return [$score, 'Strong answer. You covered the key ideas well.', $this->missingPointsForScore($score, $rubric)];
        }

        if ($score >= 5.0) {
            return [$score, 'Partial answer. You captured some important points but could be more complete.', $this->missingPointsForScore($score, $rubric)];
        }

        return [$score, 'Needs improvement. Review the reference answer and expand on the core points.', $this->missingPointsForScore($score, $rubric)];
    }

    /**
     * @param  list<string>  $rubric
     * @return list<string>
     */
    private function missingPointsForScore(float $score, array $rubric): array
    {
        if ($score >= 8.0 || $rubric === []) {
            return [];
        }

        return array_slice($rubric, 0, max(1, min(3, count($rubric))));
    }

    private function normalizeText(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/[^\pL\pN\s]/u', ' ', $value) ?? $value;
        $value = Str::lower(trim(preg_replace('/\s+/', ' ', $value) ?? $value));

        return $value;
    }
}
