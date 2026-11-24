<?php

use App\Modules\Quiz\Services\MarkdownParser;
use App\Modules\Quiz\Standalone\Models\Note;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public int $noteId;

    public function mount(int|string $note): void
    {
        $this->noteId = (int) $this->findOwnedNote($note)->getKey();
    }

    public function render(): View
    {
        $note = $this->findOwnedNote($this->noteId);
        $parsedMarkdown = app(MarkdownParser::class)->parse($note->quizSourceMarkdown());

        return $this->view()
            ->with([
                'note' => $note,
                'sections' => $parsedMarkdown['sections'],
                'renderedMarkdown' => Str::markdown($parsedMarkdown['clean_text'], [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                ]),
            ])
            ->layout((string) config('quiz.layout'), [
                'title' => $note->quizSourceTitle(),
            ]);
    }

    private function findOwnedNote(int|string $id): Note
    {
        return Note::query()
            ->where('user_id', Auth::id())
            ->whereKey($id)
            ->firstOrFail();
    }
};
?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <header class="flex flex-col gap-3">
        <a
            href="{{ route('quiz.notes.index') }}"
            wire:navigate
            class="text-sm font-medium text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100"
        >
            &larr; All notes
        </a>
        <flux:heading size="xl">{{ $note->title }}</flux:heading>
    </header>

    @if ($sections !== [])
        <flux:card>
            <div class="flex flex-col gap-3">
                <flux:heading size="lg">Sections</flux:heading>

                <ul class="flex flex-col gap-2">
                    @foreach ($sections as $section)
                        <li wire:key="section-{{ $section['id'] }}" class="text-zinc-700 dark:text-zinc-300">
                            <span class="text-zinc-400" aria-hidden="true">{{ str_repeat('— ', $section['level'] - 1) }}</span>
                            {{ $section['heading'] }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </flux:card>
    @endif

    <article class="rounded-xl border border-zinc-200 bg-white p-6 leading-7 text-zinc-800 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200">
        <div class="space-y-4 [&_a]:text-blue-600 [&_a]:underline dark:[&_a]:text-blue-400 [&_blockquote]:border-l-4 [&_blockquote]:border-zinc-300 [&_blockquote]:pl-4 [&_code]:rounded [&_code]:bg-zinc-100 [&_code]:px-1 [&_code]:py-0.5 dark:[&_blockquote]:border-zinc-700 dark:[&_code]:bg-zinc-800 [&_h1]:text-3xl [&_h1]:font-semibold [&_h2]:text-2xl [&_h2]:font-semibold [&_h3]:text-xl [&_h3]:font-semibold [&_li]:ml-6 [&_ol]:list-decimal [&_pre]:overflow-x-auto [&_pre]:rounded-lg [&_pre]:bg-zinc-100 [&_pre]:p-4 dark:[&_pre]:bg-zinc-800 [&_ul]:list-disc">
            {!! $renderedMarkdown !!}
        </div>
    </article>

    <livewire:quiz::widgets.source-quizzes :source="$note" />
</div>
