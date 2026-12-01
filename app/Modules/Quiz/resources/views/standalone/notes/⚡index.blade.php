<?php

use App\Modules\Quiz\Standalone\Models\Note;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $title = '';

    public string $content = '';

    public ?TemporaryUploadedFile $upload = null;

    public ?string $duplicateNoteUrl = null;

    public function updatedUpload(): void
    {
        if ($this->title === '' && $this->upload instanceof TemporaryUploadedFile) {
            $this->title = pathinfo($this->upload->getClientOriginalName(), PATHINFO_FILENAME);
        }
    }

    public function saveNote(): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string', 'required_without:upload'],
            'upload' => [
                'nullable',
                'file',
                'mimetypes:text/plain,text/markdown,text/x-markdown',
                'extensions:md,markdown,txt',
                'max:10240',
                'required_without:content',
            ],
        ]);

        $content = $this->upload instanceof TemporaryUploadedFile
            ? $this->upload->getContent()
            : (string) ($validated['content'] ?? '');

        if (trim($content) === '') {
            $this->addError('content', 'Markdown content is required.');

            return;
        }

        $contentHash = hash('sha256', $content);
        $existingNote = Note::query()
            ->where('user_id', Auth::id())
            ->where('content_hash', $contentHash)
            ->first();

        if ($existingNote !== null) {
            $this->duplicateNoteUrl = route('quiz.notes.show', ['note' => $existingNote->getKey()]);
            $this->addError('content', 'A note with the same Markdown already exists.');

            return;
        }

        $note = Note::query()->create([
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'content' => $content,
        ]);

        $this->redirectRoute('quiz.notes.show', ['note' => $note->getKey()]);
    }

    public function render(): View
    {
        $notes = Note::query()
            ->where('user_id', Auth::id())
            ->select(['id', 'user_id', 'title', 'updated_at'])
            ->orderByDesc('id')
            ->paginate(10);

        return $this->view()
            ->with(['notes' => $notes])
            ->layout((string) config('quiz.layout'), [
                'title' => 'Notes',
            ]);
    }
};
?>

<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    <header class="flex flex-col gap-2">
        <flux:heading size="xl">Notes</flux:heading>
        <flux:subheading>Save Markdown notes to use as sources for practice quizzes.</flux:subheading>
    </header>

    <flux:card>
        <form wire:submit="saveNote" class="flex flex-col gap-6">
            <flux:heading size="lg">Add a note</flux:heading>

            <flux:field>
                <flux:label>Title</flux:label>
                <flux:input wire:model="title" required maxlength="255" />
                <flux:error name="title" />
            </flux:field>

            <flux:field>
                <flux:label>Paste Markdown</flux:label>
                <flux:textarea wire:model="content" rows="10" placeholder="# Lesson title" />
                <flux:error name="content" />
            </flux:field>

            <flux:field>
                <flux:label>Or upload a Markdown file</flux:label>
                <input
                    type="file"
                    wire:model="upload"
                    accept=".md,.markdown,.txt,text/markdown,text/plain"
                    class="block w-full cursor-pointer rounded-lg border border-zinc-300 bg-white text-sm text-zinc-700 file:mr-4 file:border-0 file:bg-zinc-100 file:px-4 file:py-2.5 file:font-medium dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:file:bg-zinc-800"
                />
                <flux:error name="upload" />
                <flux:text size="sm" class="text-zinc-500">Markdown or plain-text files up to 10 MB.</flux:text>
            </flux:field>

            @if ($duplicateNoteUrl)
                <flux:callout variant="warning">
                    <flux:callout.text>
                        This note is already saved.
                        <a href="{{ $duplicateNoteUrl }}" wire:navigate class="font-medium underline">Open the existing note</a>
                    </flux:callout.text>
                </flux:callout>
            @endif

            <div>
                <flux:button type="submit" variant="primary">Save note</flux:button>
            </div>
        </form>
    </flux:card>

    <section class="flex flex-col gap-4">
        <flux:heading size="lg">Your notes</flux:heading>

        @if ($notes->count() === 0)
            <flux:card>
                <flux:text>You have not saved any notes yet.</flux:text>
            </flux:card>
        @else
            <div class="flex flex-col gap-3">
                @foreach ($notes as $note)
                    <a
                        wire:key="note-{{ $note->id }}"
                        href="{{ route('quiz.notes.show', ['note' => $note->id]) }}"
                        wire:navigate
                        class="rounded-xl border border-zinc-200 bg-white p-5 transition hover:border-zinc-400 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-600"
                    >
                        <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $note->title }}</span>
                        <span class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400">
                            Updated {{ $note->updated_at->diffForHumans() }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{ $notes->links() }}
        @endif
    </section>
</div>
