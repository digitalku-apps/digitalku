<?php

declare(strict_types=1);

namespace Digitalku\Core\Branding;

/**
 * Generates 50–950 shades from one base color.
 *
 * The shade whose target lightness is closest to the base color is replaced by the
 * base color itself, so the exact brand color always appears in the palette.
 */
final class Palette
{
    /** Target OKLCH lightness per shade. */
    public const array LIGHTNESS = [
        50 => 0.975, 100 => 0.94, 200 => 0.885, 300 => 0.81, 400 => 0.715, 500 => 0.62,
        600 => 0.545, 700 => 0.475, 800 => 0.405, 900 => 0.345, 950 => 0.265,
    ];

    /** Chroma relative to the base color per shade. */
    private const array CHROMA = [
        50 => 0.12, 100 => 0.25, 200 => 0.45, 300 => 0.7, 400 => 0.9, 500 => 1.0,
        600 => 1.0, 700 => 0.92, 800 => 0.8, 900 => 0.68, 950 => 0.55,
    ];

    /**
     * @return array<int, string> shade => hex
     */
    public static function generate(string $hex): array
    {
        $base = Color::fromHex($hex);
        $anchor = self::closestShade($base->l);
        $shades = [];

        foreach (self::LIGHTNESS as $shade => $lightness) {
            $shades[$shade] = $shade === $anchor
                ? strtolower('#'.ltrim($hex, '#'))
                : $base->with(l: $lightness, c: $base->c * self::CHROMA[$shade])->toHex();
        }

        return $shades;
    }

    /** Muted neutral with a hint of the base hue (used when secondary is empty). */
    public static function deriveSecondary(string $primary): string
    {
        $base = Color::fromHex($primary);

        return $base->with(l: 0.55, c: min($base->c, 0.025))->toHex();
    }

    /** Complementary hue (used when accent is empty). */
    public static function deriveAccent(string $primary): string
    {
        $base = Color::fromHex($primary);

        return $base->with(h: $base->h + 180)->toHex();
    }

    /**
     * Near-neutral grays tinted with the primary hue, for surfaces and text.
     *
     * @return array<int, string> shade => hex
     */
    public static function neutral(string $primary): array
    {
        $base = Color::fromHex($primary);
        $shades = [];

        foreach (self::LIGHTNESS as $shade => $lightness) {
            $shades[$shade] = $base->with(l: $shade === 50 ? 0.985 : $lightness, c: 0.012)->toHex();
        }

        return $shades;
    }

    /**
     * Text color on the given background: white whenever it reaches 3:1
     * (WCAG AA for UI components and large text, the usual brand-button look),
     * otherwise near-black. The settings page warns when contrast is below 4.5:1.
     */
    public static function foreground(string $background): string
    {
        $bg = Color::fromHex($background);

        return $bg->contrast(Color::fromHex('#ffffff')) >= 3.0 ? '#ffffff' : '#141414';
    }

    /** WCAG AA for normal text needs 4.5:1. */
    public static function contrastRatio(string $a, string $b): float
    {
        return Color::fromHex($a)->contrast(Color::fromHex($b));
    }

    private static function closestShade(float $lightness): int
    {
        $best = 500;
        $distance = INF;

        foreach (self::LIGHTNESS as $shade => $target) {
            if (abs($target - $lightness) < $distance) {
                $distance = abs($target - $lightness);
                $best = $shade;
            }
        }

        return $best;
    }
}
