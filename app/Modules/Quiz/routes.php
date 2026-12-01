<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(config('quiz.middleware'))
    ->prefix(trim((string) config('quiz.route_prefix', 'quizzes'), '/'))
    ->name('quiz.')
    ->group(function (): void {
        Route::livewire('/', 'quiz::quizzes.index')
            ->name('index');

        Route::livewire('/create', 'quiz::quizzes.create')
            ->name('create');

        Route::livewire('/settings', 'quiz::settings.generation')
            ->name('settings');

        Route::livewire('/folder/{folder}', 'quiz::quizzes.index')
            ->whereNumber('folder')
            ->name('folder');

        Route::livewire('/topic/{topic}', 'quiz::quizzes.index')
            ->whereNumber('topic')
            ->name('topic');

        Route::livewire('/{quiz}', 'quiz::quizzes.show')
            ->whereNumber('quiz')
            ->name('show');
    });

Route::middleware(config('quiz.middleware'))
    ->prefix('quiz-attempts')
    ->name('quiz.')
    ->group(function (): void {
        Route::livewire('/{attempt}', 'quiz::attempts.take')
            ->whereNumber('attempt')
            ->name('attempt');

        Route::livewire('/{attempt}/result', 'quiz::attempts.result')
            ->whereNumber('attempt')
            ->name('result');
    });
