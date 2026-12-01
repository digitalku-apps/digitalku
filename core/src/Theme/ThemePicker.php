<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Digitalku\Core\Localization\Locales;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Settings → Appearance → Theme: theme cards with preview and activate. */
class ThemePicker extends Component
{
    public function mount(): void
    {
        abort_unless($this->themes()->canManage(), 403);
    }

    public function activate(string $name): void
    {
        abort_unless($this->themes()->canManage(), 403);

        try {
            $theme = $this->themes()->activate($name, is_int($id = auth()->id()) ? $id : null);
        } catch (ThemeException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');

            return;
        }

        $this->dispatch('dk-toast', message: __('dk::theme.activated', ['theme' => $theme->title->resolve()]), type: 'success');
        // the options card belongs to the newly active theme
        $this->redirect(route('dk.admin.settings', ['category' => 'appearance']));
    }

    public function render(): View
    {
        $manager = $this->themes();
        $rtlActive = array_values(array_filter(Locales::active(), Locales::isRtl(...)));
        $broken = array_filter($manager->all(), fn ($t) => $t instanceof ThemeException);

        return view('dk::admin.settings.theme-picker-list', [
            'themes' => $manager->available(),
            'broken' => $broken,
            'active' => $manager->activeName(),
            'manager' => $manager,
            'rtlActive' => $rtlActive,
        ]);
    }

    private function themes(): ThemeManager
    {
        return app(ThemeManager::class);
    }
}
