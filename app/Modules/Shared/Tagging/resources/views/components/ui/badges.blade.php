@props(['tags'])

@if ($tags->isNotEmpty())
    <div {{ $attributes->class('flex flex-wrap gap-1') }}>
        @foreach ($tags as $tag)
            @php($color = $tag->color ?? \App\Modules\Shared\Tagging\Enums\TagColor::Default)
            <flux:badge
                icon="tag-ph"
                icon:variant="duotone"
                wire:key="tag-badge-{{ $tag->id }}"
                color="{{ $color }}"
                size="sm"
            >
                <span>{{ $tag->name }}</span>
            </flux:badge>
        @endforeach
    </div>
@endif
