<?php

namespace App\Modules\Shared\Tagging\Actions;

use App\Models\User;
use App\Modules\Shared\Tagging\Contracts\Taggable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SyncTags
{
    /** @param  array<int, int|string>  $tagIds */
    public function handle(Model&Taggable $taggable, User $user, array $tagIds): void
    {
        abort_unless($taggable->tagOwnerId() === $user->id, 404);

        $validated = Validator::make(['tagIds' => $tagIds], [
            'tagIds' => ['array'],
            'tagIds.*' => ['integer'],
        ])->validate();

        $requestedIds = collect($validated['tagIds'])
            ->map(static fn (int|string $id): int => (int) $id)
            ->unique();
        $availableIds = $user->tags()
            ->where('module', $taggable->tagModule())
            ->whereKey($requestedIds->all())
            ->pluck('id');

        if ($availableIds->count() !== $requestedIds->count()) {
            throw ValidationException::withMessages([
                'tagIds' => 'One or more selected tags are not available.',
            ]);
        }

        $taggable->tags()->sync($availableIds->all());
    }
}
