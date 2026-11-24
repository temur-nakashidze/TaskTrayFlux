<?php

use App\Models\User;
use App\Modules\Shared\Tagging\Actions\AttachTags;
use App\Modules\Shared\Tagging\Enums\TagColor;
use App\Modules\Shared\Tagging\Models\Tag;
use App\Modules\Tasks\Actions\Task\ForceDeleteTasks;
use App\Modules\Tasks\Models\Project;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Models\Tray;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

test('the sidebar tag manager lists only the signed-in users tags', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create(['name' => 'Personal']);
    Tag::factory()->create(['name' => 'Private']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->assertSee('Tags')
        ->assertSee('Personal')
        ->assertDontSee('Private')
        ->assertSee('aria-label="Tags"', false)
        ->assertSee('compact-sidebar-tag-'.$tag->id, false)
        ->assertSee('Collapse tags')
        ->assertSee('x-on:click="expanded = ! expanded"', false)
        ->assertSee('x-show="expanded"', false)
        ->assertDontSee('wire:click="toggleExpanded"', false)
        ->assertSee('Rename or recolor')
        ->call('startAdding')
        ->assertSee('New tag name');
});

test('users can create a tag from the sidebar', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('startAdding')
        ->assertSee('Default')
        ->assertSee('Rose')
        ->set('newTagName', '  Planning  ')
        ->set('newTagColor', TagColor::Rose->value)
        ->call('createTag')
        ->assertSee('Planning')
        ->assertDispatched('tags-updated');

    $tag = $user->tags()->where('module', 'task')->where('name', 'Planning')->firstOrFail();

    expect($tag->color)->toBe(TagColor::Rose);
});

test('users cannot create a duplicate tag name in the same module', function () {
    $user = User::factory()->create();
    Tag::factory()->for($user)->create(['name' => 'Planning']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->set('newTagName', 'Planning')
        ->call('createTag')
        ->assertHasErrors(['newTagName' => 'unique']);

    expect($user->tags()->where('module', 'task')->where('name', 'Planning')->count())->toBe(1);
});

test('users can rename and recolor their tags', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create(['name' => 'Old name']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('editTag', $tag->id)
        ->set('tagName', 'New name')
        ->set('tagColor', TagColor::Rose->value)
        ->call('updateTag')
        ->assertDispatched('tags-updated');

    expect($tag->fresh()->name)->toBe('New name')
        ->and($tag->fresh()->color)->toBe(TagColor::Rose);
});

test('users cannot rename a tag to a name already in use', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create(['name' => 'First']);
    Tag::factory()->for($user)->create(['name' => 'Taken']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('editTag', $tag->id)
        ->set('tagName', 'Taken')
        ->call('updateTag')
        ->assertHasErrors(['tagName' => 'unique']);

    expect($tag->fresh()->name)->toBe('First');
});

test('deleting a tag removes its task associations and soft deletes the tag', function () {
    $user = User::factory()->create();
    $tag = Tag::factory()->for($user)->create();
    $task = Task::factory()->for($user)->create();
    $task->tags()->attach($tag);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('confirmDelete', $tag->id)
        ->call('deleteTag')
        ->assertDispatched('tags-updated');

    $this->assertSoftDeleted($tag);
    $this->assertDatabaseMissing('taggables', [
        'taggable_type' => Task::class,
        'taggable_id' => $task->id,
        'tag_id' => $tag->id,
    ]);
});

test('tag actions cannot access another users or another modules tags', function () {
    $user = User::factory()->create();
    $otherTag = Tag::factory()->create();
    $notesTag = Tag::factory()->for($user)->create(['module' => 'notes']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('editTag', $otherTag->id)
        ->assertNotFound();

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('confirmDelete', $otherTag->id)
        ->assertNotFound();

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->call('editTag', $notesTag->id)
        ->assertNotFound();
});

test('tag managers share a user catalog only within their module', function () {
    $user = User::factory()->create();
    $taskTag = Tag::factory()->for($user)->create(['name' => 'Task tag']);
    $noteTag = Tag::factory()->for($user)->create(['module' => 'notes', 'name' => 'Note tag']);

    $this->actingAs($user);

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'task'])
        ->assertSee('Task tag')
        ->assertDontSee('Note tag');

    Livewire::test('tagging::components.sidebar.manager', ['module' => 'notes'])
        ->assertSee('Note tag')
        ->assertDontSee('Task tag')
        ->set('newTagName', 'Task tag')
        ->call('createTag')
        ->assertHasNoErrors();

    expect($user->tags()->where('module', 'notes')->where('name', 'Task tag')->exists())->toBeTrue()
        ->and($user->tags()->where('module', 'task')->whereKey($taskTag->id)->exists())->toBeTrue()
        ->and($user->tags()->where('module', 'notes')->whereKey($noteTag->id)->exists())->toBeTrue();
});

test('task tag attachment rejects ids outside the owners task catalog', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();
    $otherUserTag = Tag::factory()->create();
    $notesTag = Tag::factory()->for($user)->create(['module' => 'notes']);

    expect(fn () => app(AttachTags::class)->handle($task, $user, [[
        'id' => $otherUserTag->id,
        'name' => $otherUserTag->name,
    ]]))->toThrow(ValidationException::class);

    expect(fn () => app(AttachTags::class)->handle($task, $user, [[
        'id' => $notesTag->id,
        'name' => $notesTag->name,
    ]]))->toThrow(ValidationException::class);
});

test('task tag attachment accepts an existing tag from its owners catalog', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();
    $tag = Tag::factory()->for($user)->create(['name' => 'Selected']);

    app(AttachTags::class)->handle($task, $user, [[
        'id' => $tag->id,
        'name' => $tag->name,
    ]]);

    expect($task->tags()->whereKey($tag->id)->exists())->toBeTrue();
});

test('task entry restores a deleted tag when creating a new task with it', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create(['user_id' => $user->id]);
    $tray = Tray::factory()->forProject($project)->create();
    $tag = Tag::factory()->for($user)->create(['name' => 'Reused tag']);
    $tag->delete();

    $this->actingAs($user);

    Livewire::test('tasks::components.project.trays', ['owner' => $project])
        ->call('addTask', $tray->id, 'A tagged task', [['id' => null, 'name' => 'Reused tag']])
        ->assertDispatched('tags-updated');

    $task = Task::query()->where('title', 'A tagged task')->firstOrFail();

    expect($tag->fresh()->trashed())->toBeFalse()
        ->and($task->tags()->whereKey($tag->id)->exists())->toBeTrue();
});

test('permanently deleting a task removes its polymorphic tag associations', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create(['user_id' => $user->id]);
    $tray = Tray::factory()->forProject($project)->create();
    $task = Task::factory()->for($user)->create([
        'project_id' => $project->id,
        'tray_id' => $tray->id,
    ]);
    $tag = Tag::factory()->for($user)->create();
    $task->tags()->attach($tag);
    $task->delete();

    app(ForceDeleteTasks::class)->handle($tray, [$task->id]);

    $this->assertDatabaseMissing('taggables', [
        'taggable_type' => Task::class,
        'taggable_id' => $task->id,
        'tag_id' => $tag->id,
    ]);
});

test('the Tagging migration preserves legacy task tag associations', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create(['user_id' => $user->id]);
    $tray = Tray::factory()->forProject($project)->create();
    $task = Task::factory()->for($user)->create([
        'project_id' => $project->id,
        'tray_id' => $tray->id,
    ]);
    $tag = Tag::factory()->for($user)->create();
    $task->tags()->attach($tag);

    $migration = require app_path('Modules/Shared/Tagging/Database/Migrations/2026_11_13_220529_migrate_task_tags_to_polymorphic_tagging.php');
    $migration->down();

    $this->assertDatabaseHas('task_tag', [
        'task_id' => $task->id,
        'tag_id' => $tag->id,
    ]);

    $migration->up();

    $this->assertDatabaseHas('taggables', [
        'taggable_type' => Task::class,
        'taggable_id' => $task->id,
        'tag_id' => $tag->id,
    ]);
    expect(Schema::hasTable('task_tag'))->toBeFalse()
        ->and($task->fresh()->tags()->whereKey($tag->id)->exists())->toBeTrue();
});

test('the Tagging migration refuses to discard non-Task catalogs during rollback', function () {
    $user = User::factory()->create();
    Tag::factory()->for($user)->create(['module' => 'notes']);
    $migration = require app_path('Modules/Shared/Tagging/Database/Migrations/2026_11_13_220529_migrate_task_tags_to_polymorphic_tagging.php');

    expect(fn () => $migration->down())
        ->toThrow(RuntimeException::class, 'Cannot roll back Tagging');

    expect(Schema::hasColumn('tags', 'module'))->toBeTrue();
});
