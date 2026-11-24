<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Actions;

use App\Modules\Quiz\Contracts\QuizSource;
use App\Modules\Quiz\Contracts\QuizSourceRepository;
use App\Modules\Quiz\Jobs\GenerateQuizJob;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizFolder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

class CreateQuiz
{
    /**
     * @return list<array{alias: string, id: int|string, title: string}>
     */
    public function searchSources(Authenticatable $user, string $term = ''): array
    {
        $sources = [];

        foreach (array_keys((array) config('quiz.sources', [])) as $alias) {
            $repository = $this->repository((string) $alias);

            foreach ($repository->search($user, $term) as $source) {
                $model = $this->sourceModel($source);

                if (! $model->exists || $model->getKey() === null) {
                    continue;
                }

                $sources[] = [
                    'alias' => (string) $alias,
                    'id' => $model->getKey(),
                    'title' => $source->quizSourceTitle(),
                ];
            }
        }

        return $sources;
    }

    public function resolveSource(Authenticatable $user, string $alias, int|string $id): Model&QuizSource
    {
        $source = $this->repository($alias)->find($user, $id);

        abort_unless($source instanceof QuizSource, 404);

        $model = $this->sourceModel($source);

        abort_unless($model->exists, 404);

        return $model;
    }

    /**
     * @param  array{
     *     title: string,
     *     source_mode: 'note'|'markdown',
     *     source_alias?: string,
     *     source_id?: int|string,
     *     source_title?: string,
     *     source_content?: string,
     *     settings: array<string, mixed>
     * }  $attributes
     */
    public function handle(Authenticatable $user, array $attributes): Quiz
    {
        $limit = max(1, (int) config('quiz.generation_rate_limit', 10));
        $key = 'quiz-generation:'.$user->getAuthIdentifier();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'title' => 'You have reached the generation limit. Please wait '.max(1, (int) ceil($seconds / 60)).' minute(s) before creating another test.',
            ]);
        }

        RateLimiter::hit($key, 60 * 60);

        $validated = Validator::make($attributes, [
            'title' => ['required', 'string', 'max:255'],
            'source_mode' => ['required', Rule::in(['note', 'markdown'])],
            'source_alias' => ['required_if:source_mode,note', 'string'],
            'source_id' => ['required_if:source_mode,note', 'string'],
            'source_title' => ['required_if:source_mode,markdown', 'string', 'max:255'],
            'source_content' => ['required_if:source_mode,markdown', 'string'],
            'folder_id' => ['nullable', 'integer'],
            'settings' => [
                'required',
                'array:mcq_count,open_count,options_per_question,difficulty,section_ids,language,model,show_answers,timer_minutes,include_code_questions,extra_instructions',
            ],
            'settings.mcq_count' => ['required', 'integer', 'min:0', 'max:40'],
            'settings.open_count' => ['required', 'integer', 'min:0', 'max:20'],
            'settings.options_per_question' => ['required', 'integer', 'min:3', 'max:6'],
            'settings.difficulty' => ['required', Rule::in(['easy', 'medium', 'hard', 'mixed'])],
            'settings.section_ids' => ['present', 'array'],
            'settings.section_ids.*' => ['required', 'string', 'distinct'],
            'settings.language' => ['required', 'string', 'max:80'],
            'settings.model' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('quiz.models', []))),
            ],
            'settings.show_answers' => ['required', Rule::in(['after_each', 'after_submit', 'manual'])],
            'settings.timer_minutes' => ['present', 'nullable', 'integer', 'min:1', 'max:1440'],
            'settings.include_code_questions' => ['required', 'boolean'],
            'settings.extra_instructions' => ['present', 'nullable', 'string', 'max:500'],
        ])->validate();

        if ($validated['settings']['mcq_count'] + $validated['settings']['open_count'] < 1) {
            throw ValidationException::withMessages([
                'settings.mcq_count' => 'At least one question must be requested.',
            ]);
        }

        $source = null;
        $sourceTitle = $validated['source_title'] ?? null;
        $sourceContent = $validated['source_content'] ?? null;

        if ($validated['source_mode'] === 'note') {
            $source = $this->resolveSource($user, $validated['source_alias'], $validated['source_id']);
            $sourceTitle = $source->quizSourceTitle();
            $sourceContent = $source->quizSourceMarkdown();
        }

        if (trim((string) $sourceContent) === '') {
            abort(422, 'Source Markdown cannot be empty.');
        }

        $folderId = $validated['folder_id'] ?? null;

        if ($folderId !== null) {
            $folderId = QuizFolder::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->whereKey($folderId)
                ->value('id');

            abort_if($folderId === null, 404);
        }

        $quiz = DB::transaction(function () use ($user, $validated, $source, $sourceTitle, $sourceContent, $folderId): Quiz {
            $quiz = Quiz::query()->create([
                'user_id' => $user->getAuthIdentifier(),
                'folder_id' => $folderId,
                'title' => $validated['title'],
                'source_title' => $sourceTitle,
                'source_content' => $sourceContent,
                'source_hash' => hash('sha256', $sourceContent),
                'settings' => $validated['settings'],
                'model' => $validated['settings']['model'],
            ]);

            if ($source !== null) {
                $quiz->source()->associate($source);
                $quiz->save();
            }

            return $quiz;
        });

        GenerateQuizJob::dispatch($quiz);

        return $quiz;
    }

    private function repository(string $alias): QuizSourceRepository
    {
        $repositories = (array) config('quiz.sources', []);
        $repositoryClass = $repositories[$alias] ?? null;

        abort_unless(is_string($repositoryClass) && $repositoryClass !== '', 404);

        $repository = app($repositoryClass);

        if (! $repository instanceof QuizSourceRepository) {
            throw new LogicException("Quiz source repository [{$repositoryClass}] must implement ".QuizSourceRepository::class.'.');
        }

        return $repository;
    }

    private function sourceModel(QuizSource $source): Model&QuizSource
    {
        if (! $source instanceof Model) {
            throw new LogicException('Quiz sources must be Eloquent models.');
        }

        return $source;
    }
}
