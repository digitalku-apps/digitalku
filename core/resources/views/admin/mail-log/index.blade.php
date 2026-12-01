<x-dk::layouts.admin :title="__('dk::notifications.mail_log.title')" :description="__('dk::notifications.mail_log.intro')"
                     :breadcrumbs="[__('dk::menu.tools') => null, __('dk::notifications.mail_log.title') => null]">
    <livewire:dk-mail-log-table />
</x-dk::layouts.admin>
