<?php

use Digitalku\Core\Settings\Page\SettingsCard;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Visible text only: no scripts, styles or tags. */
function rawKeys(string $html): array
{
    $text = strip_tags((string) preg_replace('#<(script|style|template)\b.*?</\1>#si', '', $html));
    preg_match_all('/\b[a-z][a-z0-9-]*::[a-z0-9_]+(?:\.[a-z0-9_]+)+\b/', html_entity_decode($text), $m);

    return array_values(array_unique($m[0]));
}

it('shows no untranslated keys on any admin page or settings card, in every language', function (string $locale) {
    settings()->set(ThemeManager::SETTING, 'modern'); // theme options card translates its title
    app(ThemeManager::class)->refresh();
    $admin = siakadUser('super-admin');
    $admin->forceFill(['locale' => $locale])->save();
    app()->setLocale($locale);
    $this->actingAs($admin);

    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $r) => in_array('GET', $r->methods(), true) && str_starts_with((string) $r->getName(), 'dk.')
            && str_contains($r->uri(), 'admin') && ! str_contains($r->uri(), '{') && ! str_ends_with($r->uri(), '.json'));
    $found = [];
    $checked = 0;
    foreach ($routes as $route) {
        $response = $this->get('/'.ltrim($route->uri(), '/'));
        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type'), 'html')) {
            $checked++;
            foreach (rawKeys((string) $response->getContent()) as $key) {
                $found[] = $route->getName().': '.$key;
            }
        }
    }

    $settings = app(SettingsRegistry::class);
    foreach ($settings->categories($admin, true) as $category) {
        foreach ($settings->cardsFor($category, $admin) as $card) {
            foreach (rawKeys(Livewire::test(SettingsCard::class, ['category' => $category->key, 'card' => $card->key])->html()) as $key) {
                $found[] = "settings {$category->key}.{$card->key}: {$key}";
            }
        }
    }

    expect($found)->toBe([])
        ->and($checked)->toBeGreaterThan(30)
        ->and(rawKeys('<p title="x">dk::theme.custom_code.css</p><script>"siakad::a.b"</script>'))->toBe(['dk::theme.custom_code.css']);
})->with(['id', 'en', 'ar']);
