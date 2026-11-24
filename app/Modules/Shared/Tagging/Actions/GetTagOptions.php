<?php

namespace App\Modules\Shared\Tagging\Actions;

use App\Models\User;
use App\Modules\Shared\Tagging\Enums\TagColor;
use App\Modules\Shared\Tagging\Models\Tag;

final class GetTagOptions
{
    /** @return list<array{id: int, name: string, tint: string, chip: string}> */
    public function handle(User $user, string $module): array
    {
        return $user->tags()
            ->where('module', $module)
            ->orderBy('name')
            ->get()
            ->map(static function (Tag $tag): array {
                $color = $tag->color ?? TagColor::Default;

                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'tint' => $color->tint(),
                    'chip' => $color->chip(),
                ];
            })
            ->all();
    }
}
