<?php

namespace App\Modules\Shared\Tagging\Enums;

enum TagColor: string
{
    case Default = 'default';
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Yellow = 'yellow';
    case Lime = 'lime';
    case Green = 'green';
    case Emerald = 'emerald';
    case Teal = 'teal';
    case Cyan = 'cyan';
    case Sky = 'sky';
    case Blue = 'blue';
    case Indigo = 'indigo';
    case Violet = 'violet';
    case Purple = 'purple';
    case Fuchsia = 'fuchsia';
    case Pink = 'pink';
    case Rose = 'rose';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $color) => [$color->value => $color->label()])->all();
    }

    /** @return array<string, string> */
    public static function swatches(): array
    {
        return [
            'default' => 'bg-zinc-400',
            'red' => 'bg-red-500',
            'orange' => 'bg-orange-500',
            'amber' => 'bg-amber-500',
            'yellow' => 'bg-yellow-500',
            'lime' => 'bg-lime-500',
            'green' => 'bg-green-500',
            'emerald' => 'bg-emerald-500',
            'teal' => 'bg-teal-500',
            'cyan' => 'bg-cyan-500',
            'sky' => 'bg-sky-500',
            'blue' => 'bg-blue-500',
            'indigo' => 'bg-indigo-500',
            'violet' => 'bg-violet-500',
            'purple' => 'bg-purple-500',
            'fuchsia' => 'bg-fuchsia-500',
            'pink' => 'bg-pink-500',
            'rose' => 'bg-rose-500',
        ];
    }

    public static function random(): self
    {
        return collect(self::cases())->reject(fn (self $color) => $color === self::Default)->random();
    }

    public function badge(): ?string
    {
        return $this === self::Default ? null : $this->value;
    }

    public function tint(): string
    {
        return match ($this) {
            self::Default => 'text-zinc-400',
            self::Red => 'text-red-600',
            self::Orange => 'text-orange-600',
            self::Amber => 'text-amber-600',
            self::Yellow => 'text-yellow-600',
            self::Lime => 'text-lime-600',
            self::Green => 'text-green-600',
            self::Emerald => 'text-emerald-600',
            self::Teal => 'text-teal-600',
            self::Cyan => 'text-cyan-600',
            self::Sky => 'text-sky-600',
            self::Blue => 'text-blue-600',
            self::Indigo => 'text-indigo-600',
            self::Violet => 'text-violet-600',
            self::Purple => 'text-purple-600',
            self::Fuchsia => 'text-fuchsia-600',
            self::Pink => 'text-pink-600',
            self::Rose => 'text-rose-600',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Default => 'bg-zinc-400/20 text-zinc-700 dark:bg-zinc-400/40 dark:text-zinc-200',
            self::Red => 'bg-red-400/20 text-red-700 dark:bg-red-400/40 dark:text-red-200',
            self::Orange => 'bg-orange-400/20 text-orange-700 dark:bg-orange-400/40 dark:text-orange-200',
            self::Amber => 'bg-amber-400/20 text-amber-700 dark:bg-amber-400/40 dark:text-amber-200',
            self::Yellow => 'bg-yellow-400/20 text-yellow-700 dark:bg-yellow-400/40 dark:text-yellow-200',
            self::Lime => 'bg-lime-400/20 text-lime-700 dark:bg-lime-400/40 dark:text-lime-200',
            self::Green => 'bg-green-400/20 text-green-700 dark:bg-green-400/40 dark:text-green-200',
            self::Emerald => 'bg-emerald-400/20 text-emerald-700 dark:bg-emerald-400/40 dark:text-emerald-200',
            self::Teal => 'bg-teal-400/20 text-teal-700 dark:bg-teal-400/40 dark:text-teal-200',
            self::Cyan => 'bg-cyan-400/20 text-cyan-700 dark:bg-cyan-400/40 dark:text-cyan-200',
            self::Sky => 'bg-sky-400/20 text-sky-700 dark:bg-sky-400/40 dark:text-sky-200',
            self::Blue => 'bg-blue-400/20 text-blue-700 dark:bg-blue-400/40 dark:text-blue-200',
            self::Indigo => 'bg-indigo-400/20 text-indigo-700 dark:bg-indigo-400/40 dark:text-indigo-200',
            self::Violet => 'bg-violet-400/20 text-violet-700 dark:bg-violet-400/40 dark:text-violet-200',
            self::Purple => 'bg-purple-400/20 text-purple-700 dark:bg-purple-400/40 dark:text-purple-200',
            self::Fuchsia => 'bg-fuchsia-400/20 text-fuchsia-700 dark:bg-fuchsia-400/40 dark:text-fuchsia-200',
            self::Pink => 'bg-pink-400/20 text-pink-700 dark:bg-pink-400/40 dark:text-pink-200',
            self::Rose => 'bg-rose-400/20 text-rose-700 dark:bg-rose-400/40 dark:text-rose-200',
        };
    }
}
