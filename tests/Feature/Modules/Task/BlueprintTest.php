<?php

use App\Models\User;
use App\Modules\Task\Actions\Blueprints\CreateBlueprint;
use App\Modules\Task\Models\Blueprint;
use App\Modules\Task\Models\Project;
use Livewire\Livewire;

test('projects receive their blueprint through the Task module', function () {
    $project = Project::factory()->create();

    expect($project->blueprint)->toBeInstanceOf(Blueprint::class);
});

test('creating a project blueprint returns the existing module record', function () {
    $project = Project::factory()->create();

    $blueprint = app(CreateBlueprint::class)->handle($project);

    expect($blueprint)->toBeInstanceOf(Blueprint::class);
    expect($project->blueprint()->count())->toBe(1);
});

test('users can save their project blueprint through its module page', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();

    auth()->login($user);

    Livewire::test('task::pages.project.blueprint', ['project' => $project])
        ->set('blueprintText', 'Project outline')
        ->call('save');

    expect($project->blueprint->fresh()->text)->toBe('Project outline');
});
