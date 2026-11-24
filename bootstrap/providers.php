<?php

use App\Modules\Notes\Providers\NotesServiceProvider;
use App\Modules\Quiz\QuizServiceProvider;
use App\Modules\Shared\Tagging\Providers\TaggingServiceProvider;
use App\Modules\Tasks\Providers\TasksServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TaggingServiceProvider::class,
    TasksServiceProvider::class,
    NotesServiceProvider::class,
    QuizServiceProvider::class,
];
