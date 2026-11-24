<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::livewire('/notes', 'notes::pages.index')->name('notes.index');
    Route::livewire('/notes/folder/{folder}', 'notes::pages.folder')->name('notes.folder');
    Route::livewire('/notes/create', 'notes::pages.edit')->name('notes.create');
    Route::redirect('/notes/trash', '/notes')->name('notes.trash');
    Route::livewire('/notes/{note}/edit', 'notes::pages.edit')->name('notes.edit');
    Route::livewire('/notes/{note}', 'notes::pages.show')->name('notes.show');
});
