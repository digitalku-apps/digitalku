<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Commands;

use Digitalku\Core\Menu\MenuItem;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Settings\SettingsRegistry;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Route;

/** Core palette sources: admin menu, settings search, quick actions. */
final class CoreCommands
{
    public static function register(CommandRegistry $commands): void
    {
        $commands->source('menu', function (string $query, ?Authenticatable $user) {
            $group = __('dk::ui.palette.pages');
            $menu = app(MenuRegistry::class)->tree($user instanceof Authorizable ? $user : null);

            foreach ($menu as $section) {
                foreach ($section['items'] as $entry) {
                    foreach ([$entry['item'], ...$entry['children']] as $item) {
                        /** @var MenuItem $item */
                        if ($item->hasLink() && CommandRegistry::matches($query, $item->getLabel(), $item->key)) {
                            yield new Command($item->getLabel(), $group, $item->getUrl(), $item->getIcon() ?? 'arrow-right', $section['label'] ?: null);
                        }
                    }
                }
            }
        });

        $commands->source('settings', function (string $query, ?Authenticatable $user) {
            if ($query === '' || ! Route::has('dk.admin.settings')) {
                return;
            }

            $locales = array_values(array_unique([app()->getLocale(), (string) config('app.fallback_locale', 'en')]));
            foreach (app(SettingsRegistry::class)->search($query, $locales, $user instanceof Authorizable ? $user : null) as $hit) {
                yield new Command(
                    $hit['path'],
                    __('dk::ui.palette.settings'),
                    route('dk.admin.settings', ['category' => $hit['category']]).'#'.$hit['card'].($hit['field'] ? '.'.$hit['field'] : ''),
                    'settings',
                );
            }
        });

        $commands->source('actions', function (string $query) {
            $group = __('dk::ui.palette.actions');
            $actions = [
                new Command(__('dk::ui.toggle_dark'), $group, icon: 'moon', event: 'dk-toggle-dark'),
                new Command(__('dk::ui.palette.shortcuts'), $group, icon: 'keyboard', event: 'dk-shortcuts'),
            ];
            if (Route::has('dk.admin.profile.security')) {
                $actions[] = new Command(__('dk::auth.profile.security'), $group, route('dk.admin.profile.security'), 'shield-check');
            }
            $actions[] = new Command(__('dk::ui.logout'), $group, icon: 'log-out', event: 'dk-logout');

            foreach ($actions as $action) {
                if (CommandRegistry::matches($query, $action->title)) {
                    yield $action;
                }
            }
        });
    }
}
