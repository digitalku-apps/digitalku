<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

/**
 * Form inside a drawer. Opened from anywhere with
 *   dk.drawer.open('user-form')  or  $dispatch('dk-drawer-open', { name: 'user-form', params: { id: 5 } })
 * Table actions made with Action::drawer('edit', 'user-form') pass the row id.
 */
abstract class DrawerForm extends Form
{
    /** Drawer name; defaults to the kebab-cased class name. */
    protected function drawerName(): string
    {
        return str(class_basename(static::class))->kebab()->toString();
    }

    /** sm | md | lg | xl */
    protected function drawerSize(): string
    {
        return 'md';
    }

    public function mount(string|int|null $id = null): void
    {
        $this->fillForm(null);
    }

    /** @param  array<string, mixed>  $params */
    public function open(array $params = []): void
    {
        $id = $params['id'] ?? null;
        $this->fillForm(is_string($id) || is_int($id) ? $id : null);
    }

    protected function title(): ?string
    {
        return $this->isCreating() ? __('dk::ui.form.create') : __('dk::ui.form.edit');
    }

    protected function afterSave(): void
    {
        parent::afterSave();
        $this->dispatch('dk-drawer-close', name: $this->drawerName());
    }

    protected function viewData(): array
    {
        return ['drawer' => $this->drawerName(), 'drawerSize' => $this->drawerSize()] + parent::viewData();
    }
}
