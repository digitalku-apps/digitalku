<div id="notifications">
    <x-dk::card :title="__('dk::notifications.preferences')" :description="__('dk::notifications.preferences_intro')">
        @if (! $mailReady)
            <x-dk::alert variant="warning" class="mb-4">{{ __('dk::notifications.mail_not_configured') }}</x-dk::alert>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-gray-500 uppercase">
                    <tr>
                        <th class="py-2 text-start">{{ __('dk::notifications.columns.notification') }}</th>
                        <th class="w-24 py-2 text-center">{{ __('dk::notifications.channels.database') }}</th>
                        <th class="w-24 py-2 text-center">{{ __('dk::notifications.channels.mail') }}</th>
                    </tr>
                </thead>
                @foreach ($groups as $group => $items)
                    <tbody class="border-t border-gray-200 dark:border-gray-800">
                        <tr><td colspan="3" class="pt-3 pb-1 text-xs font-semibold text-gray-500 uppercase">{{ app('translator')->has('dk::notifications.groups.'.$group) ? __('dk::notifications.groups.'.$group) : \Illuminate\Support\Str::headline($group) }}</td></tr>
                        @foreach ($items as $item)
                            <tr wire:key="pref-{{ $item['type']->key }}" data-type="{{ $item['type']->key }}">
                                <td class="py-2 pe-4">
                                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $item['type']->getLabel() }}
                                        @if ($item['type']->isMandatory())<x-dk::badge class="ms-1">{{ __('dk::notifications.mandatory') }}</x-dk::badge>@endif
                                    </p>
                                    @if ($item['type']->getDescription())<p class="text-xs text-gray-500">{{ $item['type']->getDescription() }}</p>@endif
                                </td>
                                @foreach (\Digitalku\Core\Notifications\NotificationRegistry::CHANNELS as $channel)
                                    <td class="py-2 text-center">
                                        <input type="checkbox" class="size-4 accent-primary-600" aria-label="{{ $item['type']->getLabel() }} — {{ __('dk::notifications.channels.'.$channel) }}"
                                               @checked(in_array($channel, $item['chosen'], true)) @disabled($item['type']->isMandatory())
                                               wire:click="toggle('{{ $item['type']->key }}', '{{ $channel }}')">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </x-dk::card>
</div>
