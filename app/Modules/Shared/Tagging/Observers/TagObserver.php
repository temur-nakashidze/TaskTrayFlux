<?php

namespace App\Modules\Shared\Tagging\Observers;

use App\Modules\Shared\Tagging\Models\Tag;
use Illuminate\Support\Facades\DB;

class TagObserver
{
    public function deleting(Tag $tag): void
    {
        DB::table('taggables')->where('tag_id', $tag->id)->delete();
    }
}
