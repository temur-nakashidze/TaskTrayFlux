<?php

namespace App\Support;

final class Initials
{
    public static function make(?string $name, int $length = 2): string
    {
        preg_match_all('/[\p{L}\p{N}]+/u', (string) $name, $matches);
        $words = $matches[0];

        if ($words === []) {
            return '';
        }

        $initials = count($words) > 1
            ? collect($words)->take($length)->map(fn (string $w) => mb_substr($w, 0, 1))->implode('')
            : mb_substr($words[0], 0, $length);

        // mb_strtoupper turns Georgian ა into Mtavruli Ა, so leave Georgian as typed
        return preg_match('/\p{Georgian}/u', $initials) ? $initials : mb_strtoupper($initials);
    }
}
