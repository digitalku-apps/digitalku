{{-- Attribution required by the license (AGPL-3.0 §7(b), see LICENSE). Rendered by core on every web page; text and link are fixed, styling may follow the theme. --}}
@php(app(\Digitalku\Core\Theme\ThemeManager::class)->creditRendered = true)
<p {{ $attributes->class('dk-credit text-xs text-gray-500 dark:text-gray-400') }} data-dk-credit>
    {{ \Digitalku\Core\Attribution\Attribution::TEXT }} <a href="{{ \Digitalku\Core\Attribution\Attribution::URL }}" target="_blank" rel="noopener" class="font-medium text-gray-600 hover:text-primary-600 dark:text-gray-300">{{ \Digitalku\Core\Attribution\Attribution::NAME }}</a>
</p>
