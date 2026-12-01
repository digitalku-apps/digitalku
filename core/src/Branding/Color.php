<?php

declare(strict_types=1);

namespace Digitalku\Core\Branding;

use InvalidArgumentException;

/**
 * A color in OKLCH (perceptual) space with conversion to/from sRGB hex.
 * Math: https://bottosson.github.io/posts/oklab/
 */
final readonly class Color
{
    public function __construct(
        public float $l, // lightness 0..1
        public float $c, // chroma 0..~0.4
        public float $h, // hue 0..360
    ) {}

    public static function fromHex(string $hex): self
    {
        if (! preg_match('/^#?([0-9a-f]{6})$/i', trim($hex), $m)) {
            throw new InvalidArgumentException("Invalid hex color [{$hex}].");
        }

        [$r, $g, $b] = array_map(fn (string $p) => hexdec($p) / 255, str_split($m[1], 2));

        [$r, $g, $b] = array_map(self::toLinear(...), [$r, $g, $b]);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m2 = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;

        [$l, $m2, $s] = [self::cbrt($l), self::cbrt($m2), self::cbrt($s)];

        $L = 0.2104542553 * $l + 0.7936177850 * $m2 - 0.0040720468 * $s;
        $A = 1.9779984951 * $l - 2.4285922050 * $m2 + 0.4505937099 * $s;
        $B = 0.0259040371 * $l + 0.7827717662 * $m2 - 0.8086757660 * $s;

        $c = sqrt($A * $A + $B * $B);
        $h = $c < 1e-6 ? 0.0 : fmod(rad2deg(atan2($B, $A)) + 360, 360);

        return new self($L, $c, $h);
    }

    public function with(?float $l = null, ?float $c = null, ?float $h = null): self
    {
        return new self(
            max(0.0, min(1.0, $l ?? $this->l)),
            max(0.0, $c ?? $this->c),
            fmod(($h ?? $this->h) + 360, 360),
        );
    }

    /**
     * sRGB hex. Out-of-gamut colors keep lightness and hue; chroma is reduced until they fit.
     */
    public function toHex(): string
    {
        $rgb = $this->toLinearRgb($this->c);

        if (! self::inGamut($rgb)) {
            $low = 0.0;
            $high = $this->c;

            for ($i = 0; $i < 24; $i++) {
                $mid = ($low + $high) / 2;
                self::inGamut($this->toLinearRgb($mid)) ? $low = $mid : $high = $mid;
            }

            $rgb = $this->toLinearRgb($low);
        }

        return '#'.implode('', array_map(
            fn (float $v) => str_pad(dechex((int) round(max(0, min(1, self::toGamma($v))) * 255)), 2, '0', STR_PAD_LEFT),
            $rgb,
        ));
    }

    /** WCAG relative luminance (0..1). */
    public function luminance(): float
    {
        [$r, $g, $b] = array_map(fn (float $v) => max(0.0, min(1.0, $v)), $this->toLinearRgb($this->c));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** WCAG contrast ratio (1..21). */
    public function contrast(self $other): float
    {
        [$a, $b] = [$this->luminance(), $other->luminance()];

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /** @return array{float, float, float} */
    private function toLinearRgb(float $chroma): array
    {
        $a = $chroma * cos(deg2rad($this->h));
        $b = $chroma * sin(deg2rad($this->h));

        $l = ($this->l + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($this->l - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($this->l - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }

    /** @param array{float, float, float} $rgb */
    private static function inGamut(array $rgb): bool
    {
        foreach ($rgb as $v) {
            if ($v < -0.0001 || $v > 1.0001) {
                return false;
            }
        }

        return true;
    }

    private static function toLinear(float $v): float
    {
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }

    private static function toGamma(float $v): float
    {
        return $v <= 0.0031308 ? 12.92 * $v : 1.055 * ($v ** (1 / 2.4)) - 0.055;
    }

    private static function cbrt(float $v): float
    {
        return $v < 0 ? -((-$v) ** (1 / 3)) : $v ** (1 / 3);
    }
}
