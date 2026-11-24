<?php

namespace App\Modules\Shared\Tagging\Contracts;

use App\Modules\Shared\Tagging\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

interface Taggable
{
    /** @return MorphToMany<Tag, static> */
    public function tags(): MorphToMany;

    public function tagModule(): string;

    public function tagOwnerId(): int;
}
