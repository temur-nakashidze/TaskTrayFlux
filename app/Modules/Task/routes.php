<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::livewire('/', 'task::pages.dropzone.index')->name('dashboard');
    Route::livewire('/dashboard', 'task::pages.dropzone.index')->name('dashboard');
    Route::livewire('/project/{project}', 'task::pages.project.index')->name('project');
    Route::livewire('/project/{project}/workbench', 'task::pages.workbench.index')->name('workbench');
    Route::livewire('/project/{project}/shelf/{shelf}', 'task::pages.project.shelf')->name('shelf');
    Route::livewire('/project/{project}/blueprint', 'task::pages.project.blueprint')->name('blueprint');
});
