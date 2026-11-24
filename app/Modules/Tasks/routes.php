<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::livewire('/', 'tasks::pages.dropzone.index')->name('dashboard');
    Route::livewire('/dashboard', 'tasks::pages.dropzone.index')->name('dashboard');
    Route::livewire('/project/{project}', 'tasks::pages.project.index')->name('project');
    Route::livewire('/project/{project}/workbench', 'tasks::pages.workbench.index')->name('workbench');
    Route::livewire('/project/{project}/shelf/{shelf}', 'tasks::pages.project.shelf')->name('shelf');
    Route::livewire('/project/{project}/blueprint', 'tasks::pages.project.blueprint')->name('blueprint');
});
