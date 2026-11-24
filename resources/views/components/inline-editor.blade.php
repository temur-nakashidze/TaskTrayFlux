@props(['id', 'method', 'value' => '', 'placeholder' => 'Start writing…', 'savedEvent' => 'markdown-saved'])

@php
    $tools = [
        ['icon' => 'bold', 'command' => 'toggleBold', 'label' => 'Bold'],
        ['icon' => 'italic', 'command' => 'toggleItalic', 'label' => 'Italic'],
        ['icon' => 'strikethrough', 'command' => 'toggleStrike', 'label' => 'Strikethrough'],
        'sep',
        ['icon' => 'h2', 'command' => 'toggleHeading', 'attrs' => ['level' => 2], 'label' => 'Heading 2'],
        ['icon' => 'h3', 'command' => 'toggleHeading', 'attrs' => ['level' => 3], 'label' => 'Heading 3'],
        'sep',
        ['icon' => 'list-bullet', 'command' => 'toggleBulletList', 'label' => 'Bullet list'],
        ['icon' => 'numbered-list', 'command' => 'toggleOrderedList', 'label' => 'Numbered list'],
        ['icon' => 'code-bracket', 'command' => 'toggleCodeBlock', 'label' => 'Code block'],
    ];
@endphp

<div
    wire:key="inline-editor-{{ $method }}-{{ $id }}"
    wire:ignore
    x-data="markdownEditor(null, @js($value), @js($savedEvent), @js($placeholder), @js(['method' => $method, 'id' => $id, 'delay' => 800]))"
    x-on:click.self="focusEnd()"
    class="min-h-0 flex-1 cursor-text"
>
    <x-ui.context-menu class="h-full">
        <div data-editor class="min-h-[60vh] px-8 py-6"></div>

        <x-slot:menu>
            @foreach ($tools as $tool)
                @if ($tool === 'sep')
                    <flux:separator class="my-1" />
                @else
                    <x-ui.context-menu.item
                        :icon="$tool['icon']"
                        x-on:mousedown.prevent="null"
                        x-on:click="run('{{ $tool['command'] }}', {{ \Illuminate\Support\Js::from($tool['attrs'] ?? null) }})"
                    >
                        {{ $tool['label'] }}
                    </x-ui.context-menu.item>
                @endif
            @endforeach
        </x-slot:menu>
    </x-ui.context-menu>
</div>
