<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\Auth\Users;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Last versions of the custom code, with restore (Settings → Appearance → Custom code). */
class CustomCodeHistory extends Component
{
    public ?int $viewing = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can(CustomCode::PERMISSION), 403);
    }

    public function show(int $id): void
    {
        $this->viewing = $id;
    }

    public function restore(int $id): mixed
    {
        abort_unless(auth()->user()?->can(CustomCode::PERMISSION), 403);
        if (! PasswordConfirmation::isRecent()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.settings', ['category' => 'appearance'])));
        }

        $version = CustomCodeVersion::query()->findOrFail($id);
        CustomCode::restore($version, is_int($user = auth()->id()) ? $user : null);
        Audit::record('custom_code.restored', properties: ['version' => $id]);

        $this->viewing = null;
        $this->dispatch('dk-drawer-close', name: 'custom-code-history');
        $this->dispatch('dk-settings-reload');
        $this->dispatch('dk-toast', message: __('dk::theme.custom_code.restored'), type: 'success');

        return null;
    }

    public function render(): View
    {
        $versions = CustomCode::versions();

        return view('dk::admin.settings.custom-code-history-drawer', [
            'versions' => $versions,
            'current' => $this->viewing !== null ? $versions->firstWhere('id', $this->viewing) : null,
            'users' => (new (Users::model()))->newQuery()->whereIn('id', $versions->pluck('user_id')->filter())->pluck('name', 'id'),
        ]);
    }
}
