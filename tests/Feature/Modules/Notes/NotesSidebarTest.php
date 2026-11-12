<?php

use App\Models\User;
use App\Modules\Notes\Models\NoteFolder;
use Livewire\Livewire;

it('shows Task and Notes as module switches without replacing the current page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Task module')
        ->assertSee('Notes module')
        ->assertSee("Alpine.\$persist('task').as('sidebar-module')", false)
        ->assertSee("contextualSidebarCollapsed: Alpine.\$persist(false).as('contextual-sidebar-collapsed')", false)
        ->assertSee('collapsible="mobile"', false)
        ->assertSee('aria-label="Modules"', false)
        ->assertSee('x-bind:class="contextualSidebarCollapsed ? \'w-28! px-2!\' : \'w-88 px-4!\'"', false)
        ->assertSee('x-bind:data-flux-sidebar-collapsed-desktop', false)
        ->assertDontSee('id="sidebar-context-panel" x-show=', false)
        ->assertSee('x-show="activeModule === \'task\'"', false)
        ->assertSee('x-show="activeModule === \'notes\'"', false);
});

it('shows an owner’s nested folders as navigation in separate sortable sibling lists', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $root = NoteFolder::factory()->for($user)->create(['name' => 'Research']);
    $child = NoteFolder::factory()->for($user)->under($root)->create(['name' => 'Sources']);
    NoteFolder::factory()->for($otherUser)->create(['name' => 'Private']);
    auth()->login($user);

    Livewire::test('notes::components.sidebar.folders')
        ->assertSee('Research')
        ->assertSee('Sources')
        ->assertDontSee('Private')
        ->assertSee('aria-label="Research / Sources"', false)
        ->assertSee('in-data-flux-sidebar-collapsed-desktop:grid', false)
        ->assertSee('wire:sort:group="note-folders-root"', false)
        ->assertSee('wire:sort:group="note-folders-'.$root->id.'"', false)
        ->assertSee('wire:sort:item="'.$root->id.'"', false)
        ->assertSee('wire:sort:item="'.$child->id.'"', false)
        ->assertSee('href="'.route('notes.index').'"', false)
        ->assertSee('Notes workspace')
        ->assertSee('branched-navmenu-list', false)
        ->assertSee('group/branched-navmenu-item', false)
        ->assertSee('Toggle Research subfolders')
        ->assertSee('aria-label="Notes"', false)
        ->assertDontSee('aria-label="All notes"', false)
        ->assertDontSee('>All notes</span>', false)
        ->assertSee('wire:click="$dispatch(\'open-notes-trash\')"', false);
});

it('creates nested folders from the sidebar and supports rename and delete actions', function () {
    $user = User::factory()->create();
    $parent = NoteFolder::factory()->for($user)->create();
    auth()->login($user);

    $sidebar = Livewire::test('notes::components.sidebar.folders')
        ->call('openCreateFolder', $parent->id)
        ->set('folderName', 'Child folder')
        ->call('saveFolder')
        ->assertHasNoErrors();

    $child = NoteFolder::query()
        ->whereBelongsTo($user)
        ->where('parent_folder_id', $parent->id)
        ->where('name', 'Child folder')
        ->firstOrFail();

    $sidebar->call('openRenameFolder', $child->id)
        ->set('folderName', 'Renamed child')
        ->call('saveFolder')
        ->assertHasNoErrors();

    expect($child->fresh()->name)->toBe('Renamed child');

    $sidebar->call('deleteFolder', $child->id);

    expect($child->fresh()->trashed())->toBeTrue();
});

it('rejects blank folder names without creating a folder', function () {
    $user = User::factory()->create();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.folders')
        ->call('openCreateFolder')
        ->set('folderName', '   ')
        ->call('saveFolder')
        ->assertHasErrors(['folderName' => 'required']);

    expect($user->noteFolders()->count())->toBe(0);
});

it('reorders only siblings within the same parent folder', function () {
    $user = User::factory()->create();
    $parent = NoteFolder::factory()->for($user)->create();
    $otherParent = NoteFolder::factory()->for($user)->create();
    $first = NoteFolder::factory()->for($user)->under($parent)->create();
    $second = NoteFolder::factory()->for($user)->under($parent)->create();
    $third = NoteFolder::factory()->for($user)->under($parent)->create();
    $otherSibling = NoteFolder::factory()->for($user)->under($otherParent)->create();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.folders')
        ->call('moveFolder', $first->id, 2);

    expect($second->fresh()->position)->toBe(0);
    expect($third->fresh()->position)->toBe(1);
    expect($first->fresh()->position)->toBe(2);
    expect($otherSibling->fresh()->position)->toBe(0);
    expect($first->fresh()->parent_folder_id)->toBe($parent->id);
});

it('appends new folders after existing siblings starting at position zero', function () {
    $user = User::factory()->create();
    $parent = NoteFolder::factory()->for($user)->create();
    $first = NoteFolder::factory()->for($user)->under($parent)->create();
    $second = NoteFolder::factory()->for($user)->under($parent)->create();

    expect($first->position)->toBe(0);
    expect($second->position)->toBe(1);
});

it('does not allow reordering another user’s folder', function () {
    $folder = NoteFolder::factory()->create();

    auth()->login(User::factory()->create());

    Livewire::test('notes::components.sidebar.folders')
        ->call('moveFolder', $folder->id, 0)
        ->assertNotFound();
});
