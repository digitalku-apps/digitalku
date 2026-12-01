{{--
    Put right before </body> of every theme layout:  <x-dk::theme.body />
    Renders the admin preview bar, the language suggestion bar, the credit
    (when the theme has no footer slot for it) and the custom body JS.
--}}
@php
    $themes = app(\Digitalku\Core\Theme\ThemeManager::class);
    $locales = \Digitalku\Core\Localization\Locales::active();
    $current = app()->getLocale();
    $offers = [];
    if (count($locales) > 1) {
        foreach ($locales as $code) {
            if ($code !== $current) {
                $offers[$code] = [
                    'text' => __('dk::localization.suggest.text', ['language' => \Digitalku\Core\Localization\Locales::native($code)], $code),
                    'action' => __('dk::localization.suggest.switch', [], $code),
                    'dismiss' => __('dk::localization.suggest.dismiss', [], $code),
                    'url' => \Digitalku\Core\Localization\Locales::url($code),
                    'dir' => \Digitalku\Core\Localization\Locales::isRtl($code) ? 'rtl' : 'ltr',
                ];
            }
        }
    }
    $customJsBody = \Digitalku\Core\Theme\CustomCode::get('js_body');
    $bar = 'box-sizing:border-box;inline-size:100%;position:fixed;inset-inline:0;z-index:2147483000;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.75rem;padding:.6rem 1rem;font:500 14px/1.4 system-ui,sans-serif;';
    $btn = 'border:0;border-radius:6px;padding:.35rem .8rem;font:inherit;cursor:pointer;';
@endphp

@if ($themes->isPreviewing())
    <div data-dk-theme-preview style="{{ $bar }}inset-block-end:0;background:#111827;color:#fff">
        <span>{{ __('dk::theme.preview.bar', ['theme' => $themes->current()?->title->resolve()]) }}</span>
        <form method="POST" action="{{ route('dk.admin.theme.preview.stop') }}" style="margin:0">
            @csrf
            <button type="submit" style="{{ $btn }}background:#fff;color:#111827">{{ __('dk::theme.preview.stop') }}</button>
        </form>
    </div>
@endif

@if ($offers !== [])
    <div data-dk-locale-suggest style="display:none;{{ str_replace(['position:fixed;inset-inline:0;z-index:2147483000;', 'display:flex;'], '', $bar) }}background:#eff6ff;color:#1e3a8a;border-block-end:1px solid #bfdbfe"></div>
    <script>
        (() => {
            const offers = @js($offers), current = @js($current), key = 'dk-locale-suggest';
            try { if (localStorage.getItem(key)) return; } catch (e) {}
            const pick = (navigator.languages || [navigator.language]).map(l => String(l).toLowerCase().split('-')[0]);
            for (const code of pick) {
                if (code === current) return;
                const offer = offers[code];
                if (! offer) continue;
                const bar = document.querySelector('[data-dk-locale-suggest]');
                if (! bar) return;
                bar.dir = offer.dir;
                bar.lang = code;
                const text = document.createElement('span'); text.textContent = offer.text;
                const go = document.createElement('a'); go.href = offer.url; go.textContent = offer.action; go.hreflang = code;
                go.style.cssText = @js($btn) + 'background:#1d4ed8;color:#fff;text-decoration:none';
                const close = document.createElement('button'); close.type = 'button'; close.textContent = offer.dismiss;
                close.style.cssText = @js($btn) + 'background:transparent;color:inherit';
                close.onclick = () => { bar.style.display = 'none'; try { localStorage.setItem(key, '1'); } catch (e) {} };
                bar.append(text, go, close);
                document.body.prepend(bar); // top of the page, pushes content down instead of covering it
                bar.style.display = 'flex';
                return;
            }
        })();
    </script>
@endif

@unless ($themes->creditRendered)
    <footer style="display:flex;justify-content:center;padding:1rem"><x-dk::credit /></footer>
@endunless

@if ($customJsBody !== ''){!! $customJsBody !!}@endif
