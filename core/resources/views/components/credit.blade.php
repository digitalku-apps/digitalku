{{-- Attribution required by the license (AGPL-3.0 §7(b)). Rendered by core on every web page. --}}
@php(app(\Digitalku\Core\Theme\ThemeManager::class)->creditRendered = true)
<p {{ $attributes->class('dk-credit text-xs text-gray-500 dark:text-gray-400') }} data-dk-credit>
    Powered by <a href="https://digitalku.com" target="_blank" rel="noopener" class="font-medium text-gray-600 hover:text-primary-600 dark:text-gray-300">Digitalku</a>
</p>
