<?php

namespace App\Modules\Shared\Tagging\Actions;

use App\Models\User;
use App\Modules\Shared\Tagging\Contracts\Taggable;
use App\Modules\Shared\Tagging\Enums\TagColor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class AttachTags
{
    /** @param  array<int, array{id: ?int, name: string}>  $tags */
    public function handle(Model&Taggable $taggable, User $user, array $tags): void
    {
        abort_unless($taggable->tagOwnerId() === $user->id, 404);

        $validated = Validator::make(['tags' => $tags], [
            'tags' => ['array'],
            'tags.*' => ['array:id,name'],
            'tags.*.id' => ['nullable', 'integer'],
            'tags.*.name' => ['required', 'string'],
        ])->validate();

        $tagInputs = collect($validated['tags']);
        $requestedIds = $tagInputs->whereNotNull('id')->pluck('id')->unique()->values();
        $catalog = $user->tags()->where('module', $taggable->tagModule());

        /** @var Collection<int, int> $ids */
        $ids = $catalog->whereKey($requestedIds->all())->pluck('id');

        if ($ids->count() !== $requestedIds->count()) {
            throw ValidationException::withMessages([
                'tags' => 'One or more selected tags are not available.',
            ]);
        }

        foreach ($tagInputs->whereNull('id')->pluck('name') as $name) {
            $name = mb_substr(trim($name), 0, 50);

            if ($name === '') {
                continue;
            }

            $tag = $user->tags()
                ->where('module', $taggable->tagModule())
                ->withTrashed()
                ->firstOrNew(['name' => $name], ['color' => TagColor::random()]);

            if (! $tag->exists) {
                $tag->module = $taggable->tagModule();
                $tag->save();
            } elseif ($tag->trashed()) {
                $tag->restore();
            }

            $ids->push($tag->id);
        }

        $taggable->tags()->syncWithoutDetaching($ids->unique()->all());
    }
}
