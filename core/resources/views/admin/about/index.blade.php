@php
    use Digitalku\Core\System\About;
    $app = About::app();
    $canDetails = auth()->user()?->can('core.health.view');
@endphp
<x-dk::layouts.admin :title="__('dk::menu.about')" :breadcrumbs="[__('dk::menu.tools') => null, __('dk::menu.about') => null]">
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-dk::card>
                <div class="flex flex-wrap items-center gap-4">
                    <span class="flex size-12 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-950"><x-dk::icon name="graduation-cap" class="size-6" /></span>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $app['title'] }}</h2>
                        <p class="text-sm text-gray-500">{{ __('dk::about.version', ['version' => $app['version']]) }} · Digitalku Core {{ \Digitalku\Core\Digitalku::version() }}</p>
                    </div>
                </div>
            </x-dk::card>

            <x-dk::card :title="__('dk::about.license')">
                <div class="space-y-3 text-sm text-gray-700 dark:text-gray-300">
                    <p>{{ __('dk::about.license_text') }}</p>
                    <p>{{ __('dk::about.attribution_text') }}</p>
                    <p class="flex flex-wrap gap-4">
                        <a href="https://www.gnu.org/licenses/agpl-3.0.html" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline">GNU AGPL v3</a>
                        <a href="https://github.com/digitalku-apps" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline">{{ __('dk::about.source') }}</a>
                        <a href="https://www.digitalku.com" target="_blank" rel="noopener" class="font-medium text-primary-600 hover:underline">digitalku.com</a>
                    </p>
                </div>
            </x-dk::card>

            @if ($canDetails)
                <x-dk::card :title="__('dk::about.packages')" :description="__('dk::about.packages_help')" :padding="false">
                    <div x-data="{ open: false }">
                        <div class="px-5 py-3"><x-dk::button variant="outline" size="sm" icon="list" @click="open = !open">{{ __('dk::about.show_packages', ['count' => count(About::packages())]) }}</x-dk::button></div>
                        <div x-cloak x-show="open" class="max-h-[32rem] overflow-y-auto border-t border-gray-200 dark:border-gray-800">
                            <table class="w-full text-sm">
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                    @foreach (About::packages() as $package)
                                        <tr><td class="px-5 py-2 font-mono text-xs" dir="ltr">{{ $package['name'] }}</td><td class="px-5 py-2 text-xs text-gray-500" dir="ltr">{{ $package['version'] }}</td><td class="px-5 py-2 text-xs">{{ $package['license'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-dk::card>
            @endif
        </div>

        <div class="space-y-6">
            @if ($canDetails)
                <x-dk::card :title="__('dk::about.system')">
                    <dl class="space-y-2 text-sm">
                        @foreach (About::environment() as $label => $value)
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">{{ $label }}</dt><dd class="text-end font-medium text-gray-900 dark:text-gray-100" dir="ltr">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </x-dk::card>
            @endif

            <x-dk::card :title="__('dk::about.modules_theme')">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('dk::about.theme') }}</dt>
                        <dd class="font-medium">{{ ($theme = About::theme()) ? $theme['title'].' '.$theme['version'] : '—' }}</dd>
                    </div>
                    @forelse (About::modules() as $module)
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500">{{ $module['title'] }}</dt>
                            <dd class="flex items-center gap-2 font-medium">{{ $module['version'] }} @unless ($module['enabled'])<x-dk::badge>{{ __('dk::about.disabled') }}</x-dk::badge>@endunless</dd>
                        </div>
                    @empty
                        <p class="text-gray-500">{{ __('dk::about.no_modules') }}</p>
                    @endforelse
                </dl>
            </x-dk::card>
        </div>
    </div>
</x-dk::layouts.admin>
