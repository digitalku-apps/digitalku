<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Digitalku\Core\Audit\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Translations page: edit texts inline per language, stored as overrides. */
class TranslationsEditor extends Component
{
    use WithFileUploads;

    public const int PER_PAGE = 50;

    #[Url(as: 'ns')]
    public string $namespace = 'dk';

    #[Url(as: 'g')]
    public string $group = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** all | missing | changed */
    #[Url(as: 'f')]
    public string $filter = 'all';

    #[Url(as: 'p')]
    public int $page = 1;

    public string $importLocale = '';

    public mixed $importFile = null;

    public function mount(): void
    {
        Gate::authorize('core.translations.view');
        $this->normalise();
        $this->importLocale = Locales::default();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['namespace', 'group', 'search', 'filter'], true)) {
            if ($property === 'namespace') {
                $this->group = '';
            }
            $this->page = 1;
            $this->normalise();
        }
    }

    public function save(string $key, string $locale, string $value): void
    {
        Gate::authorize('core.translations.update');
        abort_unless(Locales::isActive($locale) && in_array($this->group, $this->catalog()->groups($this->namespace), true), 422);

        $original = $this->catalog()->original($locale, $this->namespace, $this->group)[$key] ?? '';
        $value = mb_substr($value, 0, 10000);
        app(TranslationOverrides::class)->set($locale, $this->namespace, $this->group, $key, $value === $original ? null : $value);

        Audit::record('translations.updated', properties: ['key' => TranslationCatalog::fullKey($this->namespace, $this->group, $key), 'locale' => $locale],
            changes: ['old' => [$key => $original], 'attributes' => [$key => $value]]);
        $this->dispatch('dk-toast', message: __('dk::localization.saved'));
    }

    public function revert(string $key, string $locale): void
    {
        Gate::authorize('core.translations.update');
        app(TranslationOverrides::class)->set($locale, $this->namespace, $this->group, $key, null);
        Audit::record('translations.reverted', properties: ['key' => TranslationCatalog::fullKey($this->namespace, $this->group, $key), 'locale' => $locale]);
        $this->dispatch('dk-toast', message: __('dk::localization.reverted'));
    }

    public function export(string $locale): StreamedResponse
    {
        Gate::authorize('core.translations.view');
        abort_unless(Locales::isKnown($locale), 422);
        $json = (string) json_encode($this->catalog()->effective($locale), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response()->streamDownload(fn () => print ($json), 'translations-'.$locale.'.json', ['Content-Type' => 'application/json']);
    }

    public function import(): void
    {
        Gate::authorize('core.translations.update');
        $this->validate([
            'importLocale' => ['required', 'in:'.implode(',', Locales::active())],
            'importFile' => ['required', 'file', 'max:5120', 'extensions:json'],
        ], [], ['importFile' => __('dk::localization.file'), 'importLocale' => __('dk::ui.language')]);

        $data = $this->importFile instanceof UploadedFile ? json_decode((string) file_get_contents($this->importFile->getRealPath()), true) : null;
        if (! is_array($data)) {
            $this->addError('importFile', __('dk::localization.cli.invalid'));

            return;
        }

        $count = $this->catalog()->import($this->importLocale, $data);
        Audit::record('translations.imported', properties: ['locale' => $this->importLocale, 'count' => $count]);
        $this->reset('importFile');
        $this->dispatch('dk-drawer-close', name: 'translations-import');
        $this->dispatch('dk-toast', message: __('dk::localization.imported', ['count' => $count]), type: 'success');
    }

    public function render(): View
    {
        $locales = Locales::active();
        $rows = $this->group !== '' ? $this->catalog()->rows($this->namespace, $this->group, $locales) : [];

        $needle = mb_strtolower(trim($this->search));
        $rows = array_values(array_filter($rows, function (array $row) use ($needle) {
            if ($this->filter === 'missing' && ! in_array('', $row['values'], true)) {
                return false;
            }
            if ($this->filter === 'changed' && ! in_array(true, $row['changed'], true)) {
                return false;
            }

            return $needle === '' || str_contains(mb_strtolower($row['key'].' '.implode(' ', $row['values'])), $needle);
        }));

        $pages = max(1, (int) ceil(count($rows) / self::PER_PAGE));
        $page = min(max(1, $this->page), $pages);

        return view('dk::admin.translations.editor', [
            'locales' => $locales,
            'namespaces' => $this->namespaceOptions(),
            'groups' => $this->catalog()->groups($this->namespace),
            'rows' => array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => count($rows),
            'pages' => $pages,
            'currentPage' => $page,
            'canEdit' => Gate::allows('core.translations.update'),
        ]);
    }

    /** @return array<string, string> */
    private function namespaceOptions(): array
    {
        $options = [];
        foreach (array_keys($this->catalog()->namespaces()) as $namespace) {
            if ($this->catalog()->groups($namespace) === []) {
                continue;
            }
            $options[$namespace] = match ($namespace) {
                '*' => __('dk::localization.namespace_app'),
                'dk' => __('dk::localization.namespace_core'),
                default => __('dk::localization.namespace_module', ['name' => $namespace]),
            };
        }

        return $options;
    }

    private function normalise(): void
    {
        $namespaces = $this->namespaceOptions();
        if (! array_key_exists($this->namespace, $namespaces)) {
            $this->namespace = (string) (array_key_first($namespaces) ?? 'dk');
        }
        $groups = $this->catalog()->groups($this->namespace);
        if (! in_array($this->group, $groups, true)) {
            $this->group = $groups[0] ?? '';
        }
        if (! in_array($this->filter, ['all', 'missing', 'changed'], true)) {
            $this->filter = 'all';
        }
    }

    private function catalog(): TranslationCatalog
    {
        return app(TranslationCatalog::class);
    }
}
