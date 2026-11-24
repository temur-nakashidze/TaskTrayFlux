@props(['tags' => [], 'selected' => [], 'model' => 'tagIds'])

<flux:field>
    <flux:label>Tags</flux:label>
    @if (count($tags) > 0)
        <div class="flex flex-wrap gap-2">
            @foreach ($tags as $tag)
                <label
                    wire:key="tag-picker-{{ $tag['id'] }}"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-sm {{ $tag['chip'] }}"
                >
                    <input
                        type="checkbox"
                        wire:model="{{ $model }}"
                        value="{{ $tag['id'] }}"
                        @checked(in_array($tag['id'], $selected))
                        class="text-accent focus:ring-accent/30 size-4 rounded border-zinc-400"
                    />
                    <span>{{ $tag['name'] }}</span>
                </label>
            @endforeach
        </div>
    @else
        <flux:text size="sm">No tags in this module yet. Add tags from the sidebar.</flux:text>
    @endif
    <flux:error :name="$model.'.*'" />
</flux:field>
