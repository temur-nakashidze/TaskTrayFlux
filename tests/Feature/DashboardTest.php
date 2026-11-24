<?php

use App\Models\User;
use App\Modules\Tasks\Models\Project;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('Tags')
        ->assertSee('No tags yet')
        ->assertSee('Add tag')
        ->assertSee('duration-300 ease-in-out', false)
        ->assertSee('overflow-x-clip', false)
        ->assertSee('collapsible="mobile"', false)
        ->assertSee('contextualSidebarCollapsed: Alpine.$persist(false).as(\'contextual-sidebar-collapsed\')', false)
        ->assertSee('x-on:click="contextualSidebarCollapsed = !contextualSidebarCollapsed"', false)
        ->assertSee('x-bind:class="contextualSidebarCollapsed ? \'w-28! px-2!\' : \'w-88 px-4!\'"', false)
        ->assertSee('x-bind:data-flux-sidebar-collapsed-desktop', false)
        ->assertDontSee('id="sidebar-context-panel" x-show=', false)
        ->assertSee('aria-label="Color appearance"', false)
        ->assertSee('aria-label="Theme colors"', false)
        ->assertSee('aria-label="User menu"', false)
        ->assertSee('x-bind:aria-label="contextualSidebarCollapsed ? \'Expand contextual sidebar\' : \'Collapse contextual sidebar\'"', false)
        ->assertSee('size-8 fill-zinc-600 text-white dark:text-black', false)
        ->assertSee('aria-label="Modules"', false);
});

test('sidebar projects show compact initials and keep sort handles', function () {
    $user = User::factory()->create();
    $twoWordProject = Project::factory()->for($user)->create(['name' => 'Design Studio', 'color' => 'violet']);
    $twoWordProject->shelves()->create(['name' => 'Research']);
    Project::factory()->for($user)->create(['name' => 'Personal']);

    $this->actingAs($user);

    Livewire::test('tasks::components.sidebar.projects-list')
        ->assertSee('DS')
        ->assertSee('Pe')
        ->assertSee('aria-label="Design Studio"', false)
        ->assertSee('wire:sort:handle', false)
        ->assertSee('in-data-flux-sidebar-collapsed-desktop:hidden', false)
        ->assertSee('size-8', false)
        ->assertSee('bg-violet-500/20!', false)
        ->assertSee('text-violet-700 dark:text-violet-300', false);
});

test('branched project menu renders navigable sortable project actions', function () {
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create(['name' => 'Research Studio']);

    $this->actingAs($user);

    Livewire::test('tasks::components.sidebar.projects-list')
        ->assertSee('wire:sort="moveProject"', false)
        ->assertSee('wire:sort:group="branched-projects"', false)
        ->assertSee('wire:key="branched-navmenu-item-'.$project->id.'"', false)
        ->assertSee('wire:sort:item="'.$project->id.'"', false)
        ->assertSee('wire:sort:handle', false)
        ->assertSee('href="'.route('project', $project).'"', false)
        ->assertSee('href="'.route('workbench', $project).'"', false)
        ->assertSee('Create Blueprint')
        ->assertSee('Edit')
        ->assertSee('Delete');
});
