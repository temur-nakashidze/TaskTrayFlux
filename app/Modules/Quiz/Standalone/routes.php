<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(config('quiz.middleware'))->group(function (): void {
    Route::livewire('/notes', 'quiz::standalone.notes.index')
        ->name('quiz.notes.index');

    Route::livewire('/notes/{note}', 'quiz::standalone.notes.show')
        ->whereNumber('note')
        ->name('quiz.notes.show');
});
