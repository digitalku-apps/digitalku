<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\Digitalku;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** System → Modules: list, enable/disable, uninstall (spec 01 §5). */
class ModulesPage extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('core.modules.view'), 403);
    }

    public function enable(string $name): mixed
    {
        return $this->change($name, 'enabled', fn (ModuleManager $m) => $m->enable($name));
    }

    public function disable(string $name): mixed
    {
        return $this->change($name, 'disabled', fn (ModuleManager $m) => $m->disable($name));
    }

    public function uninstall(string $name): mixed
    {
        abort_unless(auth()->user()?->can('core.modules.manage'), 403);

        if (! PasswordConfirmation::isRecent()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.modules.index')));
        }

        return $this->change($name, 'uninstalled', fn (ModuleManager $m) => $m->uninstall($name));
    }

    /** @param  \Closure(ModuleManager): void  $action */
    private function change(string $name, string $event, \Closure $action): mixed
    {
        abort_unless(auth()->user()?->can('core.modules.manage'), 403);
        $modules = app(ModuleManager::class);
        abort_unless($modules->has($name), 404);

        try {
            $action($modules);
        } catch (ModuleException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');

            return null;
        }

        session()->flash('dk.toast', ['message' => __('dk::modules.messages.'.$event, ['name' => $modules->find($name)->title()]), 'type' => 'success']);

        // Menus, routes and permissions change with the module → full reload.
        return $this->redirect(route('dk.admin.modules.index'));
    }

    public function render(): View
    {
        $manager = app(ModuleManager::class);
        $rows = [];

        foreach ($manager->all() as $module) {
            $installed = $manager->isInstalled($module->name);
            $enabled = $manager->isEnabled($module->name);
            $rows[] = [
                'module' => $module,
                'status' => ! $installed ? 'not_installed' : ($enabled ? 'enabled' : 'disabled'),
                'problems' => $manager->unmetRequirements($module),
                'dependents' => $enabled ? $manager->dependents($module->name) : [],
                'requiredBy' => $installed ? $manager->requiredBy($module->name) : [],
            ];
        }

        return view('dk::admin.modules.page', [
            'rows' => $rows,
            'coreVersion' => Digitalku::version(),
            'canManage' => (bool) auth()->user()?->can('core.modules.manage'),
        ]);
    }
}
