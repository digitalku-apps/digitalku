@php
    $t = fn (string $key, array $r = []) => __('backup::backup.'.$key, $r);
    $disks = \Digitalku\Modules\Backup\Disks::options();
    $selected = \Digitalku\Modules\Backup\Disks::selected();
    $user = auth()->user();
@endphp
@can('backup.backups.create')
    <x-dk::button size="sm" icon="database-backup" @click="dk.drawer.open('backup-run')">{{ $t('actions.run') }}</x-dk::button>
@endcan
@can('backup.backups.restore')
    <x-dk::button variant="outline" size="sm" icon="upload" @click="dk.drawer.open('backup-upload')">{{ $t('actions.upload') }}</x-dk::button>
@endcan

<x-dk::drawer name="backup-run" :title="$t('actions.run')" size="sm" :confirm-dirty="false">
    <form id="dk-backup-run" method="POST" action="{{ route('dk.backup.admin.run') }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-dk::field :label="$t('columns.type')" required>
            <div class="space-y-2">
                @foreach (\Digitalku\Modules\Backup\BackupRecord::TYPES as $type)
                    <x-dk::radio name="type" :value="$type" :label="$t('types.'.$type)" :description="$t('type_help.'.$type)" :checked="$type === 'full'" />
                @endforeach
            </div>
        </x-dk::field>
        <x-dk::field :label="$t('columns.disks')" required>
            <div class="space-y-2">
                @foreach ($disks as $disk => $label)
                    <x-dk::checkbox name="disks[]" :id="'dk-backup-disk-'.$disk" :value="$disk" :label="$label" :checked="in_array($disk, $selected, true)" />
                @endforeach
            </div>
        </x-dk::field>
        <x-dk::field :label="$t('columns.note')" for="dk-backup-note">
            <input id="dk-backup-note" name="note" type="text" maxlength="255" class="dk-input">
        </x-dk::field>
        <p class="text-xs text-gray-500" x-show="busy" x-cloak>{{ $t('running_help') }}</p>
    </form>
    <x-slot:footer>
        <x-dk::button type="submit" form="dk-backup-run" icon="database-backup">{{ $t('actions.run') }}</x-dk::button>
    </x-slot:footer>
</x-dk::drawer>

<x-dk::drawer name="backup-upload" :title="$t('actions.upload')" size="sm" :confirm-dirty="false">
    <form id="dk-backup-upload" method="POST" action="{{ route('dk.backup.admin.upload') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <p class="text-sm text-gray-500">{{ $t('upload_help', ['max' => ini_get('upload_max_filesize')]) }}</p>
        <input type="file" name="file" accept=".zip" required class="dk-input">
    </form>
    <x-slot:footer>
        <x-dk::button type="submit" form="dk-backup-upload" icon="upload">{{ $t('actions.upload') }}</x-dk::button>
    </x-slot:footer>
</x-dk::drawer>

<x-dk::drawer name="backup-restore" :title="$t('actions.restore')" size="md" :confirm-dirty="false">
    <form id="dk-backup-restore" method="POST" class="space-y-4"
          x-data="{ id: null, base: @js(route('dk.backup.admin.restore', ['backup' => '__ID__'])) }"
          @dk-drawer-open.window="if ($event.detail.name === 'backup-restore') id = $event.detail.params?.id"
          :action="base.replace('__ID__', id)">
        @csrf
        <x-dk::alert variant="danger">{{ $t('restore.warning') }}</x-dk::alert>
        <ol class="list-decimal space-y-1 ps-5 text-sm text-gray-600 dark:text-gray-400">
            @foreach (trans('backup::backup.restore.steps') as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ol>
        <x-dk::field :label="$t('restore.parts')" required>
            <div class="space-y-2">
                <x-dk::checkbox name="parts[]" id="dk-restore-db" value="database" :label="$t('restore.database')" checked />
                <x-dk::checkbox name="parts[]" id="dk-restore-files" value="files" :label="$t('restore.files')" checked />
            </div>
        </x-dk::field>
        <x-dk::field :label="$t('restore.password')" for="dk-restore-password" :help="$t('restore.password_help')">
            <input id="dk-restore-password" name="password" type="password" class="dk-input" autocomplete="off">
        </x-dk::field>
        <x-dk::field :label="$t('restore.type_name', ['name' => setting('general.identity.name')])" for="dk-restore-name" required>
            <input id="dk-restore-name" name="confirm_name" type="text" required class="dk-input" autocomplete="off">
        </x-dk::field>
    </form>
    <x-slot:footer>
        <x-dk::button type="submit" form="dk-backup-restore" variant="danger" icon="history">{{ $t('actions.restore') }}</x-dk::button>
    </x-slot:footer>
</x-dk::drawer>
