@props([
    'model',
    'value' => '',
    'savedEvent' => 'note-saved',
    'editorId' => 'note-markdown-editor',
])

<div
    wire:key="{{ $editorId }}"
    wire:ignore
    x-data="markdownEditor(@js($model), @js($value), @js($savedEvent), 'Write your note in Markdown…')"
    class="focus-within:ring-accent/20 rounded-lg border border-zinc-200 bg-white transition-colors focus-within:border-zinc-400 focus-within:ring-2 dark:border-zinc-700 dark:bg-zinc-900 dark:focus-within:border-zinc-500"
>
    <div class="sticky top-0 z-10 flex flex-wrap gap-1 rounded-t-lg border-b border-zinc-200 bg-white/90 p-1.5 backdrop-blur dark:border-zinc-700 dark:bg-zinc-900/90">
        @php
            $tools = [
                ['icon' => 'bold', 'command' => 'toggleBold', 'active' => 'bold', 'label' => 'Bold'],
                ['icon' => 'italic', 'command' => 'toggleItalic', 'active' => 'italic', 'label' => 'Italic'],
                ['icon' => 'strikethrough', 'command' => 'toggleStrike', 'active' => 'strike', 'label' => 'Strikethrough'],
                'sep',
                [
                    'icon' => 'h2',
                    'command' => 'toggleHeading',
                    'active' => 'heading',
                    'attrs' => ['level' => 2],
                    'label' => 'Heading 2',
                ],
                [
                    'icon' => 'h3',
                    'command' => 'toggleHeading',
                    'active' => 'heading',
                    'attrs' => ['level' => 3],
                    'label' => 'Heading 3',
                ],
                'sep',
                [
                    'icon' => 'list-bullet',
                    'command' => 'toggleBulletList',
                    'active' => 'bulletList',
                    'label' => 'Bullet list',
                ],
                [
                    'icon' => 'numbered-list',
                    'command' => 'toggleOrderedList',
                    'active' => 'orderedList',
                    'label' => 'Numbered list',
                ],
                [
                    'icon' => 'code-bracket',
                    'command' => 'toggleCodeBlock',
                    'active' => 'codeBlock',
                    'label' => 'Code block',
                ],
            ];
        @endphp

        @foreach ($tools as $tool)
            @if ($tool === 'sep')
                <flux:separator vertical class="mx-1" />
            @else
                <flux:button
                    type="button"
                    size="sm"
                    variant="subtle"
                    :icon="$tool['icon']"
                    aria-label="{{ $tool['label'] }}"
                    x-on:mousedown.prevent="null"
                    x-on:click="run('{{ $tool['command'] }}', @js($tool['attrs'] ?? null))"
                    x-bind:class="isActive('{{ $tool['active'] }}', @js($tool['attrs'] ?? null)) &&
                        'bg-zinc-200 dark:bg-zinc-700'"
                />
            @endif
        @endforeach
    </div>
    <div x-ref="editor" class="min-h-72 p-4"></div>
</div>
