@php
    $manager = app(\Digitalku\Modules\Backup\BackupManager::class);
    $last = $manager->lastSuccess();
@endphp
<x-dk::layouts.admin :title="__('backup::backup.menu')" :description="__('backup::backup.intro')"
                     :breadcrumbs="[__('dk::menu.tools') => null, __('backup::backup.menu') => null]">
    <div class="space-y-6">
        @if (session('dk-backup.error'))
            <x-dk::alert variant="danger" :title="__('backup::backup.failed')">{{ session('dk-backup.error') }}</x-dk::alert>
        @endif
        <div class="grid gap-4 sm:grid-cols-3">
            <x-dk::stat-card variant="primary" :label="__('backup::backup.stats.last')" :value="$last?->created_at?->diffForHumans() ?? '—'" icon="database-backup" />
            <x-dk::stat-card variant="accent" :label="__('backup::backup.stats.method')" :value="__('backup::backup.methods.'.$manager->dumpMethod())" icon="cpu" />
            <x-dk::stat-card variant="info" :label="__('backup::backup.stats.schedule')" :value="__('backup::backup.frequencies.'.setting('system.backup.frequency', 'off'))" icon="calendar-clock" />
        </div>
        <livewire:dk-backups-table />
    </div>
</x-dk::layouts.admin>
