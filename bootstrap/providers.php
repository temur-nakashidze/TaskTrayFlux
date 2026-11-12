<?php

use App\Modules\Notes\Providers\NotesServiceProvider;
use App\Modules\Task\Providers\TaskServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TaskServiceProvider::class,
    NotesServiceProvider::class,
];
