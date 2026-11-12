<?php

use App\Models\User;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use Livewire\Livewire;

it('requires authentication to open the notes workspace', function () {
    $this->get(route('notes.index'))
        ->assertRedirect(route('login'));
});

it('renders the notes workspace for an authenticated user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notes.index'))
        ->assertOk()
        ->assertSee('sticky top-0 z-60', false)
        ->assertSee('class="space-y-6 p-6"', false)
        ->assertSee('New note')
        ->assertSee('New folder')
        ->assertSee('wire:sort:group="note-folders-root"', false)
        ->assertSee('wire:click="$dispatch(\'open-notes-trash\')"', false);
});

it('uses the Task-style sticky header on Notes edit and show pages', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $this->actingAs($user);

    $this->get(route('notes.create'))
        ->assertOk()
        ->assertSee('sticky top-0 z-60', false)
        ->assertSee('class="space-y-6 p-6"', false);

    $this->get(route('notes.show', $note))
        ->assertOk()
        ->assertSee('sticky top-0 z-60', false)
        ->assertSee('class="space-y-6 p-6"', false);
});

it('redirects the legacy Notes trash URL to the Notes workspace', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notes.trash'))
        ->assertRedirect(route('notes.index'));
});

it('keeps another users notes private', function () {
    $owner = User::factory()->create();
    $note = Note::factory()->for($owner)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('notes.show', $note))
        ->assertNotFound();
});

it('saves markdown notes through the existing editor workflow', function () {
    $user = User::factory()->create();
    auth()->login($user);

    Livewire::test('notes::pages.edit')
        ->set('title', 'Planning')
        ->set('body', "# Next steps\n\nWrite the first draft.")
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('note-saved');

    $note = Note::query()->whereBelongsTo($user)->firstOrFail();

    expect($note->title)->toBe('Planning');
    expect($note->body)->toBe("# Next steps\n\nWrite the first draft.");
});

it('creates and renames nested folders from the notes workspace', function () {
    $user = User::factory()->create();
    auth()->login($user);

    $workspace = Livewire::test('notes::pages.index')
        ->set('folderName', 'Research')
        ->call('saveFolder')
        ->assertHasNoErrors();

    $root = NoteFolder::query()->whereBelongsTo($user)->where('name', 'Research')->firstOrFail();

    $workspace->set('folderId', $root->id)
        ->call('openFolderModal')
        ->set('folderName', 'Sources')
        ->call('saveFolder')
        ->assertHasNoErrors();

    $child = NoteFolder::query()->whereBelongsTo($user)->where('name', 'Sources')->firstOrFail();

    expect($child->parent_folder_id)->toBe($root->id);

    $workspace->call('openFolderModal', $child->id)
        ->set('folderName', 'References')
        ->call('saveFolder')
        ->assertHasNoErrors();

    expect($child->fresh()->name)->toBe('References');
});

it('creates subfolders from the folder card context menu', function () {
    $user = User::factory()->create();
    $parent = NoteFolder::factory()->for($user)->create();
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->assertSee('wire:sort:item="'.$parent->id.'"', false)
        ->assertSee('New subfolder')
        ->assertSee('Rename')
        ->call('openFolderModal', null, $parent->id)
        ->set('folderName', 'Child folder')
        ->call('saveFolder')
        ->assertHasNoErrors();

    expect($user->noteFolders()->where('name', 'Child folder')->value('parent_folder_id'))
        ->toBe($parent->id);
});

it('reorders only folders in the current folder and owner scope', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $parent = NoteFolder::factory()->for($user)->create();
    $first = NoteFolder::factory()->for($user)->under($parent)->create();
    $second = NoteFolder::factory()->for($user)->under($parent)->create();
    $third = NoteFolder::factory()->for($user)->under($parent)->create();
    $otherParent = NoteFolder::factory()->for($user)->create();
    $otherSibling = NoteFolder::factory()->for($user)->under($otherParent)->create();
    $foreignFolder = NoteFolder::factory()->for($otherUser)->create();
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $parent->id)
        ->call('moveFolder', $otherSibling->id, 0)
        ->assertNotFound();

    Livewire::test('notes::pages.index')
        ->set('folderId', $parent->id)
        ->call('moveFolder', $foreignFolder->id, 0)
        ->assertNotFound();

    Livewire::test('notes::pages.index')
        ->set('folderId', $parent->id)
        ->call('moveFolder', $first->id, 2);

    expect($second->fresh()->position)->toBe(0);
    expect($third->fresh()->position)->toBe(1);
    expect($first->fresh()->position)->toBe(2);
    expect($otherSibling->fresh()->position)->toBe(0);
});

it('updates an existing note through its owner-scoped editor', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    auth()->login($user);

    Livewire::test('notes::pages.edit', ['note' => $note])
        ->set('title', 'Updated title')
        ->set('body', 'Updated Markdown')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('note-saved');

    expect($note->fresh()->title)->toBe('Updated title');
    expect($note->fresh()->body)->toBe('Updated Markdown');
});

it('rejects a folder owned by another user when saving a note', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->create();
    auth()->login($user);

    Livewire::test('notes::pages.edit')
        ->set('title', 'Private note')
        ->set('folderId', (string) $folder->id)
        ->call('save')
        ->assertHasErrors(['folderId']);

    $this->assertDatabaseMissing('notes', [
        'user_id' => $user->id,
        'title' => 'Private note',
    ]);
});

it('restores a deleted folder together with its nested folders and notes', function () {
    $user = User::factory()->create();
    $root = NoteFolder::factory()->for($user)->create(['name' => 'Root folder']);
    $child = NoteFolder::factory()->for($user)->under($root)->create(['name' => 'Nested folder']);
    $note = Note::factory()->for($user)->inFolder($child)->create();
    $root->delete();

    expect($child->fresh()->trashed())->toBeTrue();
    expect($note->fresh()->trashed())->toBeTrue();

    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->assertSee('wire:key="trashed-folder-'.$root->id.'"', false)
        ->assertDontSee('wire:key="trashed-folder-'.$child->id.'"', false)
        ->set('selectedFolders', [$root->id])
        ->call('restoreFolders');

    expect($root->fresh()->trashed())->toBeFalse();
    expect($child->fresh()->trashed())->toBeFalse();
    expect($note->fresh()->trashed())->toBeFalse();
});

it('permanently deletes a trashed folder and its complete subtree', function () {
    $user = User::factory()->create();
    $root = NoteFolder::factory()->for($user)->create();
    $child = NoteFolder::factory()->for($user)->under($root)->create();
    $note = Note::factory()->for($user)->inFolder($child)->create();
    $root->delete();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->set('selectedFolders', [$root->id])
        ->call('deleteFoldersForever');

    $this->assertDatabaseMissing('note_folders', ['id' => $root->id]);
    $this->assertDatabaseMissing('note_folders', ['id' => $child->id]);
    $this->assertDatabaseMissing('notes', ['id' => $note->id]);
});

it('restores selected trashed notes without restoring unrelated folders', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    $selectedNote = Note::factory()->for($user)->inFolder($folder)->create(['title' => 'Selected note']);
    $otherNote = Note::factory()->for($user)->create();
    $selectedNote->delete();
    $otherNote->delete();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->dispatch('open-notes-trash')
        ->assertSee('Selected note')
        ->set('selectedNotes', [$selectedNote->id])
        ->call('restoreNotes');

    expect($selectedNote->fresh()->trashed())->toBeFalse();
    expect($otherNote->fresh()->trashed())->toBeTrue();
    expect($folder->fresh()->trashed())->toBeFalse();
});

it('restores a trashed note by restoring its deleted folder tree', function () {
    $user = User::factory()->create();
    $root = NoteFolder::factory()->for($user)->create();
    $child = NoteFolder::factory()->for($user)->under($root)->create();
    $note = Note::factory()->for($user)->inFolder($child)->create();
    $root->delete();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->set('selectedNotes', [$note->id])
        ->call('restoreNotes');

    expect($root->fresh()->trashed())->toBeFalse();
    expect($child->fresh()->trashed())->toBeFalse();
    expect($note->fresh()->trashed())->toBeFalse();
});

it('permanently deletes only selected trashed notes owned by the current user', function () {
    $user = User::factory()->create();
    $selectedNote = Note::factory()->for($user)->create();
    $otherUserNote = Note::factory()->create();
    $selectedNote->delete();
    $otherUserNote->delete();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->set('selectedNotes', [$selectedNote->id, $otherUserNote->id])
        ->call('deleteNotesForever');

    $this->assertDatabaseMissing('notes', ['id' => $selectedNote->id]);
    $this->assertDatabaseHas('notes', ['id' => $otherUserNote->id]);
});

it('does not restore trashed folders or notes selected from another user', function () {
    $otherUser = User::factory()->create();
    $folder = NoteFolder::factory()->for($otherUser)->create();
    $note = Note::factory()->for($otherUser)->create();
    $folder->delete();
    $note->delete();
    auth()->login(User::factory()->create());

    Livewire::test('notes::components.sidebar.trash-modal')
        ->set('selectedFolders', [$folder->id])
        ->call('restoreFolders')
        ->set('selectedNotes', [$note->id])
        ->call('restoreNotes');

    expect($folder->fresh()->trashed())->toBeTrue();
    expect($note->fresh()->trashed())->toBeTrue();
});

it('renders note markdown while stripping embedded html', function () {
    $note = Note::factory()->create([
        'title' => 'Rendered note',
        'body' => "# Safe heading\n\n<script>alert('unsafe')</script>",
    ]);

    $this->actingAs($note->user)
        ->get(route('notes.show', $note))
        ->assertOk()
        ->assertSee('<h1>Safe heading</h1>', false)
        ->assertDontSee("<script>alert('unsafe')</script>", false);
});
