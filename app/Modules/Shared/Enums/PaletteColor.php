<?php

namespace App\Modules\Shared\Enums;

enum PaletteColor: string
{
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
    case Slate = 'slate';
    case Gray = 'gray';
    case Zinc = 'zinc';
    case Neutral = 'neutral';
    case Stone = 'stone';
    case Mauve = 'mauve';
    case Olive = 'olive';
    case Mist = 'mist';
    case Taupe = 'taupe';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isNeutral(): bool
    {
        return in_array($this, [self::Slate, self::Gray, self::Zinc, self::Neutral, self::Stone, self::Mauve, self::Olive, self::Mist, self::Taupe], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $color): array => [$color->value => $color->label()])
            ->all();
    }

    /** @return array<string, string> */
    public static function swatches(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $color): array => [$color->value => $color->cssColor(500)])
            ->all();
    }

    public function cssColor(int $shade): string
    {
        return "var(--color-{$this->value}-{$shade})";
    }

    /**
     * Defines the same shade roles Flux uses for its colored controls so UI
     * components can build their own states from one shared palette.
     */
    public function cssVariables(): string
    {
        $variables = [
            '--palette-tint' => $this->cssColor(50),
            '--palette-soft-foreground' => $this->cssColor(200),
            '--palette-muted' => $this->cssColor(300),
            '--palette-soft' => $this->cssColor(400),
            '--palette-border' => $this->cssColor(500),
            '--palette-strong' => $this->cssColor(700),
            '--palette-deep' => $this->cssColor(950),
        ];

        return collect($variables)
            ->map(fn (string $value, string $name): string => "{$name}: {$value}")
            ->implode('; ');
    }
}
