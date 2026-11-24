<?php

use App\Modules\Notes\Integrations\Quiz\NoteQuizSourceRepository;

return [
    'layout' => 'layouts.app',
    'route_prefix' => 'quizzes',
    'middleware' => ['web', 'auth'],
    'sources' => [
        'note' => NoteQuizSourceRepository::class,
    ],
    'default_model' => env('QUIZ_MODEL', 'gpt-4o-mini'),
    'models' => [
        env('QUIZ_MODEL', 'gpt-4o-mini') => env('QUIZ_MODEL_LABEL', 'GPT-4o mini'),
    ],
    'max_chars' => 24000,
    'generation_rate_limit' => 10,
    'defaults' => [
        'mcq_count' => 10,
        'open_count' => 5,
        'options_per_question' => 4,
        'difficulty' => 'medium',
        'section_ids' => [],
        'language' => 'en',
        'model' => env('QUIZ_MODEL', 'gpt-4o-mini'),
        'show_answers' => 'after_submit',
        'timer_minutes' => null,
        'include_code_questions' => true,
        'extra_instructions' => null,
    ],
];
