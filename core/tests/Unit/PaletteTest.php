<?php

use Digitalku\Core\Branding\Color;
use Digitalku\Core\Branding\Palette;

it('round-trips hex through OKLCH', function (string $hex) {
    expect(Color::fromHex($hex)->toHex())->toBe($hex);
})->with(['#1677ff', '#52c41a', '#ff4d4f', '#000000', '#ffffff', '#808080']);

it('generates eleven shades that get darker and keep the base color', function () {
    $shades = Palette::generate('#1677ff');

    expect(array_keys($shades))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])
        ->and($shades)->toContain('#1677ff')
        ->each->toMatch('/^#[0-9a-f]{6}$/');

    $luminance = array_map(fn ($hex) => Color::fromHex($hex)->luminance(), array_values($shades));
    $sorted = $luminance;
    rsort($sorted);
    expect($luminance)->toBe($sorted);
});

it('derives secondary and accent colors', function () {
    $secondary = Color::fromHex(Palette::deriveSecondary('#1677ff'));
    $accent = Color::fromHex(Palette::deriveAccent('#1677ff'));
    $primary = Color::fromHex('#1677ff');

    expect($secondary->c)->toBeLessThan(0.03)
        ->and(abs(fmod($accent->h - $primary->h + 360, 360) - 180))->toBeLessThan(5);
});

it('picks a readable foreground and computes WCAG contrast', function () {
    expect(Palette::foreground('#1677ff'))->toBe('#ffffff')
        ->and(Palette::foreground('#faad14'))->toBe('#141414')
        ->and(round(Palette::contrastRatio('#000000', '#ffffff'), 1))->toBe(21.0);
});

it('rejects invalid colors', function () {
    Color::fromHex('blue');
})->throws(InvalidArgumentException::class);
