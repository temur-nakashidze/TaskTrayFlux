<?php

namespace App\Modules\Shared\Tagging\Concerns;

use App\Modules\Shared\Tagging\Contracts\Taggable;
use App\Modules\Shared\Tagging\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasTags
{
    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable', 'taggables')
            ->where('tags.module', $this->tagModule())
            ->withTimestamps();
    }

    protected static function bootHasTags(): void
    {
        static::deleting(function (Model&Taggable $taggable): void {
            if (method_exists($taggable, 'isForceDeleting') && ! $taggable->isForceDeleting()) {
                return;
            }

            $taggable->tags()->detach();
        });
    }
}
