<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::livewire('/notes', 'notes::pages.index')->name('notes.index');
    Route::livewire('/notes/folder/{folder}', 'notes::pages.folder')->name('notes.folder');
});
