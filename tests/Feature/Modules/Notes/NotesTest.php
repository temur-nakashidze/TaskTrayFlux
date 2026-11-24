<?php

use App\Models\User;
use App\Modules\Notes\Models\Note;
use App\Modules\Notes\Models\NoteFolder;
use App\Modules\Shared\Tagging\Models\Tag;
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

it('renames the open folder from its page header', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create(['name' => 'Research']);
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->assertSee('wire:key="note-folder-name-'.$folder->id.'"', false)
        ->assertDontSee('Rename folder')
        ->call('renameCurrentFolder', 'Updated research')
        ->assertHasNoErrors()
        ->assertSee('Updated research');

    expect($folder->fresh()->name)->toBe('Updated research');
});

it('rejects invalid names when renaming the open folder', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create(['name' => 'Research']);
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('renameCurrentFolder', ' ')
        ->assertHasErrors(['name']);

    expect($folder->fresh()->name)->toBe('Research');
});

it('does not rename another users folder from the page header', function () {
    $folder = NoteFolder::factory()->create(['name' => 'Private folder']);
    $this->actingAs(User::factory()->create())
        ->get(route('notes.index', ['folder' => $folder->id]))
        ->assertNotFound();

    expect($folder->fresh()->name)->toBe('Private folder');
});

it('shows a folders notes without its subfolders and selects the first note', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    NoteFolder::factory()->for($user)->under($folder)->create(['name' => 'Sidebar-only subfolder']);
    $secondNote = Note::factory()->for($user)->inFolder($folder)->create([
        'title' => 'Second note',
        'body' => '# SECOND_NOTE_CONTENT',
    ]);
    Note::factory()->for($user)->inFolder($folder)->create([
        'title' => 'First note',
        'body' => '# FIRST_NOTE_CONTENT',
    ]);
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->assertSee('wire:sort="moveNote"', false)
        ->assertSee('wire:sort:group="folder-notes-'.$folder->id.'"', false)
        ->assertSee('wire:sort:item="'.$secondNote->id.'"', false)
        ->assertSee('Delete note')
        ->assertSee('overflow-y-auto overscroll-contain', false)
        ->assertSee('lg:border-r', false)
        ->assertDontSee('min-h-96 min-w-0 rounded-lg border', false)
        ->assertSee('First note')
        ->assertSee('<h1>FIRST_NOTE_CONTENT</h1>', false)
        ->assertDontSee('Sidebar-only subfolder')
        ->call('selectNote', $secondNote->id)
        ->assertSee('<h1>SECOND_NOTE_CONTENT</h1>', false);
});

it('persists note order only within the open folder and owner scope', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    $first = Note::factory()->for($user)->inFolder($folder)->create();
    $second = Note::factory()->for($user)->inFolder($folder)->create();
    $third = Note::factory()->for($user)->inFolder($folder)->create();
    $first->forceFill(['position' => 0])->save();
    $second->forceFill(['position' => 1])->save();
    $third->forceFill(['position' => 2])->save();
    $otherFolder = NoteFolder::factory()->for($user)->create();
    $otherFolderNote = Note::factory()->for($user)->inFolder($otherFolder)->create();
    $foreignNote = Note::factory()->for($otherUser)->create();
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('moveNote', $first->id, 2)
        ->assertHasNoErrors();

    expect($second->fresh()->position)->toBe(0);
    expect($third->fresh()->position)->toBe(1);
    expect($first->fresh()->position)->toBe(2);
    expect($otherFolderNote->fresh()->position)->toBe(0);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('moveNote', $otherFolderNote->id, 0)
        ->assertNotFound();

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('moveNote', $foreignNote->id, 0)
        ->assertNotFound();
});

it('creates an untitled note in the open folder and saves it in the inline editor', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    $existingNote = Note::factory()->for($user)->inFolder($folder)->create([
        'title' => 'Existing note',
    ]);
    auth()->login($user);

    $workspace = Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('addNote')
        ->assertSee('Untitled')
        ->assertSee('Existing note')
        ->assertSee('wire:model="noteTitle"', false)
        ->assertSee('Save note')
        ->assertHasNoErrors();

    $note = Note::query()
        ->whereBelongsTo($user)
        ->where('folder_id', $folder->id)
        ->where('title', 'Untitled')
        ->firstOrFail();

    expect($note->title)->toBe('Untitled')
        ->and($note->position)->toBe(0)
        ->and($existingNote->fresh()->position)->toBe(1);

    $workspace->set('noteTitle', 'Meeting notes')
        ->set('noteBody', '# Discussion')
        ->call('saveSelectedNote')
        ->assertHasNoErrors()
        ->assertSee('<h1>Discussion</h1>', false);

    expect($note->fresh()->title)->toBe('Meeting notes')
        ->and($note->fresh()->body)->toBe('# Discussion');
});

it('keeps an inline note untitled when its edited title is blank', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('addNote')
        ->set('noteTitle', ' ')
        ->call('saveSelectedNote')
        ->assertHasErrors(['noteTitle']);

    expect($user->notes()->where('folder_id', $folder->id)->value('title'))->toBe('Untitled');
});

it('saves an inline note before selecting another note', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    $existingNote = Note::factory()->for($user)->inFolder($folder)->create([
        'title' => 'Existing note',
        'body' => 'Existing content',
    ]);
    auth()->login($user);

    $workspace = Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('addNote')
        ->set('noteTitle', 'Draft title')
        ->set('noteBody', 'Draft content')
        ->call('selectNote', $existingNote->id)
        ->assertSee('Existing note');

    $createdNote = Note::query()->whereBelongsTo($user)->where('folder_id', $folder->id)
        ->where('title', 'Draft title')
        ->firstOrFail();

    expect($createdNote->body)->toBe('Draft content');
});

it('does not select a note outside the open folder', function () {
    $user = User::factory()->create();
    $folder = NoteFolder::factory()->for($user)->create();
    $foreignNote = Note::factory()->create();
    auth()->login($user);

    Livewire::test('notes::pages.index')
        ->set('folderId', $folder->id)
        ->call('selectNote', $foreignNote->id)
        ->assertNotFound();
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

it('attaches only tags from the note owners notes catalog', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $noteTag = Tag::factory()->for($user)->create(['module' => 'notes']);
    $taskTag = Tag::factory()->for($user)->create(['module' => 'task']);
    $foreignTag = Tag::factory()->create(['module' => 'notes']);
    auth()->login($user);

    Livewire::test('notes::pages.edit', ['note' => $note])
        ->set('tagIds', [$noteTag->id])
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('note-saved');

    expect($note->tags()->whereKey($noteTag->id)->exists())->toBeTrue()
        ->and($note->tags()->whereKey($taskTag->id)->exists())->toBeFalse();

    Livewire::test('notes::pages.edit', ['note' => $note])
        ->set('tagIds', [$taskTag->id])
        ->call('save')
        ->assertHasErrors(['tagIds.0']);

    Livewire::test('notes::pages.edit', ['note' => $note])
        ->set('tagIds', [$foreignTag->id])
        ->call('save')
        ->assertHasErrors(['tagIds.0']);

    expect($note->tags()->whereKey($noteTag->id)->exists())->toBeTrue()
        ->and($note->tags()->whereKey($taskTag->id)->exists())->toBeFalse();
});

it('refreshes available note tags when the shared catalog changes', function () {
    $user = User::factory()->create();
    auth()->login($user);

    $editor = Livewire::test('notes::pages.edit')
        ->assertSee('No tags in this module yet.');

    Tag::factory()->for($user)->create(['module' => 'notes', 'name' => 'Reference']);

    $editor->dispatch('tags-updated')
        ->assertSee('Reference');
});

it('preserves note tags on soft delete and removes them on force delete', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create();
    $tag = Tag::factory()->for($user)->create(['module' => 'notes']);
    $note->tags()->attach($tag);

    $note->delete();

    expect($note->tags()->whereKey($tag->id)->exists())->toBeTrue();

    $note->forceDelete();

    $this->assertDatabaseMissing('taggables', [
        'taggable_type' => Note::class,
        'taggable_id' => $note->id,
        'tag_id' => $tag->id,
    ]);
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
    $tag = Tag::factory()->for($user)->create(['module' => 'notes']);
    $note->tags()->attach($tag);
    $root->delete();
    auth()->login($user);

    Livewire::test('notes::components.sidebar.trash-modal')
        ->set('selectedFolders', [$root->id])
        ->call('forceDeleteFolders');

    $this->assertDatabaseMissing('note_folders', ['id' => $root->id]);
    $this->assertDatabaseMissing('note_folders', ['id' => $child->id]);
    $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    $this->assertDatabaseMissing('taggables', [
        'taggable_type' => Note::class,
        'taggable_id' => $note->id,
        'tag_id' => $tag->id,
    ]);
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
        ->call('forceDeleteNotes');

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
