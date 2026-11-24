<?php

use App\Modules\Shared\Tagging\Enums\TagColor;
use App\Modules\Shared\Tagging\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public string $module = 'task';

    public string $newTagName = '';

    public string $newTagColor = 'default';

    public ?int $selectedTagId = null;

    public string $tagName = '';

    public string $tagColor = 'default';

    public ?int $deletingTagId = null;

    public function mount(string $module = 'task'): void
    {
        abort_if(preg_match('/^[a-z][a-z0-9_-]*$/', $module) !== 1, 404);

        $this->module = $module;
    }

    #[Computed]
    public function tags(): Collection
    {
        return $this->tagQuery()->orderBy('name')->get();
    }

    #[Computed]
    public function tagColors(): array
    {
        return TagColor::swatches();
    }

    public function startAdding(): void
    {
        $this->newTagName = '';
        $this->newTagColor = TagColor::Default->value;
        $this->resetValidation();
        $this->modal('create-tag')->show();
    }

    public function cancelAdding(): void
    {
        $this->newTagName = '';
        $this->newTagColor = TagColor::Default->value;
        $this->resetValidation();
        $this->modal('create-tag')->close();
    }

    public function createTag(): void
    {
        $this->newTagName = trim($this->newTagName);

        $validated = $this->validate([
            'newTagName' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')->where('user_id', auth()->id())->where('module', $this->module)],
            'newTagColor' => ['required', Rule::enum(TagColor::class)],
        ]);

        auth()
            ->user()
            ->tags()
            ->create([
                'module' => $this->module,
                'name' => $validated['newTagName'],
                'color' => TagColor::from($validated['newTagColor']),
            ]);

        $this->cancelAdding();
        unset($this->tags);
        $this->dispatch('tags-updated');
    }

    public function editTag(int $tagId): void
    {
        $tag = $this->tagQuery()->findOrFail($tagId);

        $this->selectedTagId = $tag->id;
        $this->tagName = $tag->name;
        $this->tagColor = ($tag->color ?? TagColor::Default)->value;
        $this->resetValidation();
        $this->modal('edit-tag')->show();
    }

    public function updateTag(): void
    {
        $tag = $this->selectedTag();
        $this->tagName = trim($this->tagName);

        $validated = $this->validate([
            'tagName' => ['required', 'string', 'max:50', Rule::unique('tags', 'name')->where('user_id', auth()->id())->where('module', $this->module)->ignore($tag->id)],
            'tagColor' => ['required', Rule::enum(TagColor::class)],
        ]);

        $tag->update([
            'name' => $validated['tagName'],
            'color' => TagColor::from($validated['tagColor']),
        ]);

        $this->reset('selectedTagId', 'tagName', 'tagColor');
        $this->modal('edit-tag')->close();
        unset($this->tags);
        $this->dispatch('tags-updated');
    }

    public function confirmDelete(int $tagId): void
    {
        $this->tagQuery()->findOrFail($tagId);
        $this->deletingTagId = $tagId;
        $this->modal('delete-tag')->show();
    }

    public function deleteTag(): void
    {
        abort_if($this->deletingTagId === null, 404);

        $this->tagQuery()->findOrFail($this->deletingTagId)->delete();

        $this->reset('deletingTagId');
        $this->modal('delete-tag')->close();
        unset($this->tags);
        $this->dispatch('tags-updated');
    }

    #[On('tags-updated')]
    public function refreshTags(): void
    {
        unset($this->tags);
    }

    /** @return HasMany<Tag, \App\Models\User> */
    private function tagQuery(): HasMany
    {
        return auth()->user()->tags()->where('module', $this->module);
    }

    private function selectedTag(): Tag
    {
        abort_if($this->selectedTagId === null, 404);

        return $this->tagQuery()->findOrFail($this->selectedTagId);
    }
};
?>
<div class="mt-auto">
    <flux:card x-data="{ expanded: true }" :highlight="false" variant="soft" class="bg-white/30 dark:bg-zinc-800/30"
        size="sm" body="flush">
        <div class="group/tag-group in-data-flux-sidebar-collapsed-desktop:hidden" x-on:click="expanded = ! expanded">
            {{-- whole header row toggles; the buttons use .stop so they don't toggle twice --}}
            <flux:card.header class="px-2 py-2">
                <div class="flex cursor-pointer select-none items-center gap-2">
                    <flux:icon name="tag-ph" class="size-5 text-zinc-500 dark:text-zinc-200" variant="duotone" />
                    <flux:heading size="md" class="flex-1 text-zinc-500 font-medium dark:text-zinc-200">Tags
                    </flux:heading>
                    <flux:button x-on:click.stop="
							$wire.startAdding();
							expanded = true;
						"
                        icon="plus" variant="ghost" size="xs" aria-label="Add tag" title="Add tag"
                        class="opacity-0 group-hover/tag-group:opacity-100 focus:opacity-100" />
                    <flux:button x-on:click.stop="expanded = ! expanded" icon="chevron-down" variant="ghost"
                        size="xs" x-bind:aria-label="expanded ? 'Collapse tags' : 'Expand tags'"
                        x-bind:aria-expanded="expanded" x-bind:title="expanded ? 'Collapse tags' : 'Expand tags'"
                        class="transition-transform" x-bind:class="{ '-rotate-180': expanded }" />
                </div>
            </flux:card.header>

            <div x-show="expanded" x-collapse.duration.100ms x-cloak>
                <div class="flex flex-wrap gap-1.5 p-2 border-t border-zinc-900/5">
                    @forelse ($this->tags as $tag)
                        @php
                            $badgeColor =
                                $tag->color && $tag->color !== \App\Modules\Shared\Tagging\Enums\TagColor::Default
                                    ? $tag->color->value
                                    : null;
                        @endphp
                        <div wire:key="sidebar-tag-{{ $tag->id }}" class="max-w-full">
                            <x-ui.context-menu>
                                <flux:badge as="button" type="button" size="sm" icon="tag-ph"
                                    :color="$badgeColor" class="max-w-full cursor-pointer">
                                    <span class="truncate">{{ $tag->name }}</span>
                                </flux:badge>
                                <x-slot:menu>
                                    <x-ui.context-menu.item icon="pencil" wire:click="editTag({{ $tag->id }})">
                                        Edit
                                    </x-ui.context-menu.item>
                                    <x-ui.context-menu.item icon="trash" danger
                                        wire:click="confirmDelete({{ $tag->id }})">
                                        Delete
                                    </x-ui.context-menu.item>
                                </x-slot:menu>
                            </x-ui.context-menu>
                        </div>
                    @empty
                        <div class="px-2 py-2 text-sm text-zinc-500 dark:text-zinc-400">
                            No tags yet.
                            <button type="button" wire:click="startAdding"
                                class="text-accent font-medium hover:underline">
                                Add one
                            </button>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="hidden in-data-flux-sidebar-collapsed-desktop:block">
            <flux:dropdown hover position="right" align="start" class="flex justify-center">
                <flux:button icon="tag" variant="ghost" size="sm" square aria-label="Tags" title="Tags" />

                <flux:menu keep-open class="min-w-60">
                    <flux:menu.group heading="Tags">
                        <flux:menu.item icon="plus" wire:click="startAdding">Add tag</flux:menu.item>

                        @forelse ($this->tags as $tag)
                            <div wire:key="compact-sidebar-tag-{{ $tag->id }}">
                                <x-ui.context-menu class="w-full">
                                    <flux:menu.item as="button" type="button" keep-open class="w-full">
                                        <span class="flex items-center gap-2">
                                            <flux:icon.tag
                                                class="size-4 shrink-0 {{ $tag->color?->tint() ?? 'text-zinc-400' }}" />
                                            <span class="truncate">{{ $tag->name }}</span>
                                        </span>
                                    </flux:menu.item>
                                    <x-slot:menu>
                                        <x-ui.context-menu.item icon="pencil"
                                            wire:click="editTag({{ $tag->id }})">
                                            Rename or recolor
                                        </x-ui.context-menu.item>
                                        <x-ui.context-menu.item icon="trash" danger
                                            wire:click="confirmDelete({{ $tag->id }})">
                                            Delete
                                        </x-ui.context-menu.item>
                                    </x-slot:menu>
                                </x-ui.context-menu>
                            </div>
                        @empty
                            <div class="px-3 py-2 text-sm text-zinc-500 dark:text-zinc-400">No tags yet.</div>
                        @endforelse
                    </flux:menu.group>
                </flux:menu>
            </flux:dropdown>
        </div>

        <flux:modal name="create-tag" class="md:w-96">
            <div class="space-y-6">
                <flux:heading size="lg">New Tag</flux:heading>

                <flux:input label="Tag name" wire:model="newTagName" maxlength="50" />
                <flux:error name="newTagName" />
                <flux:field>
                    <flux:label>Color</flux:label>
                    <x-ui.color-picker wire:model.live="newTagColor" :colors="$this->tagColors" />
                </flux:field>
                <flux:error name="newTagColor" />

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button wire:click="createTag" variant="primary">Create</flux:button>
                </div>
            </div>
        </flux:modal>

        <flux:modal name="edit-tag" class="md:w-96">
            <div class="space-y-6">
                <flux:heading size="lg">Edit Tag</flux:heading>

                <flux:input label="Tag name" wire:model="tagName" maxlength="50" />
                <flux:error name="tagName" />
                <flux:field>
                    <flux:label>Color</flux:label>
                    <x-ui.color-picker wire:model.live="tagColor" :colors="$this->tagColors" />
                </flux:field>
                <flux:error name="tagColor" />

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button wire:click="updateTag" variant="primary">Save</flux:button>
                </div>
            </div>
        </flux:modal>

        <flux:modal name="delete-tag" class="md:w-96">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">Delete tag?</flux:heading>
                    <flux:text class="mt-2">This removes the tag from all associated items and cannot be undone.
                    </flux:text>
                </div>

                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>
                    <flux:button wire:click="deleteTag" variant="danger">Delete</flux:button>
                </div>
            </div>
        </flux:modal>
    </flux:card>
</div>
