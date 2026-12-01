<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings\Page;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\Category;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsTransfer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Settings page: category navigation, search, export and import. */
class SettingsPage extends Component
{
    use WithFileUploads;

    #[Url(except: '')]
    public string $category = '';

    public string $search = '';

    /** @var list<string> */
    public array $exportCategories = [];

    public bool $exportSecrets = false;

    /** @var UploadedFile|null */
    public $importFile = null;

    /** @var array<string, mixed>|null */
    public ?array $importPayload = null;

    /** @var list<array{key: string, label: string, old: mixed, new: mixed, status: string, error: string|null}> */
    public array $importRows = [];

    /** @var list<string> */
    public array $importSelected = [];

    public function mount(): void
    {
        $categories = $this->categories();
        abort_if($categories === [], 403);

        if (! array_key_exists($this->category, $categories)) {
            $this->category = (string) array_key_first($categories);
        }
        $this->exportCategories = array_keys($categories);
    }

    public function selectCategory(string $key): void
    {
        if (array_key_exists($key, $this->categories())) {
            $this->category = $key;
        }
    }

    /** Jump from a search result; the browser scrolls to the card afterwards. */
    public function goTo(string $category, string $card, ?string $field = null): void
    {
        $this->selectCategory($category);
        $this->search = '';
        $this->dispatch('dk-settings-focus', card: $card, field: $field);
    }

    public function export(): ?StreamedResponse
    {
        $allowed = array_keys($this->categories());
        $categories = array_values(array_intersect($this->exportCategories, $allowed));
        $this->validate(['exportCategories' => ['required', 'array', 'min:1']], [], ['exportCategories' => __('dk::settings.page.categories')]);

        if ($this->exportSecrets && ! PasswordConfirmation::isRecent()) {
            $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.settings', ['category' => $this->category])));

            return null;
        }

        $payload = app(SettingsTransfer::class)->export($categories, $this->exportSecrets);
        $payload['settings'] = array_filter($payload['settings'], fn (string $key) => $this->canAccessKey($key), ARRAY_FILTER_USE_KEY);
        Audit::record('settings.exported', properties: ['categories' => $categories, 'secrets' => $this->exportSecrets]);
        $this->dispatch('dk-drawer-close', name: 'settings-export');

        return response()->streamDownload(
            fn () => print (json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'settings-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function updatedImportFile(): void
    {
        $this->resetImport(keepFile: true);
        $this->validate(['importFile' => ['required', 'file', 'max:1024', 'mimetypes:application/json,text/plain']], [], ['importFile' => __('dk::settings.page.import_file')]);

        $payload = json_decode((string) file_get_contents($this->importFile->getRealPath()), true);

        try {
            $rows = is_array($payload) ? app(SettingsTransfer::class)->preview($payload) : throw new InvalidArgumentException;
        } catch (InvalidArgumentException) {
            $this->addError('importFile', __('dk::settings.page.import_invalid'));

            return;
        }

        $this->importPayload = $payload;
        $this->importRows = array_map(function (array $row) {
            if ($row['status'] !== 'unknown' && ! $this->canAccessKey($row['key'])) {
                $row['status'] = 'forbidden';
            }

            return $row;
        }, $rows);
        $this->importSelected = array_values(array_map(fn (array $r) => $r['key'], array_filter($this->importRows, fn (array $r) => $r['status'] === 'changed')));
    }

    public function applyImport(): void
    {
        if ($this->importPayload === null) {
            return;
        }

        $registry = app(SettingsRegistry::class);
        $keys = array_values(array_filter($this->importSelected, fn (string $key) => $this->canAccessKey($key)));

        $needsConfirm = collect($keys)->contains(function (string $key) use ($registry) {
            [$category, $card] = explode('.', $key, 3);
            $categoryDef = $registry->getCategory($category);

            return $categoryDef?->requiresPasswordConfirmation() || $categoryDef?->getCard($card)?->requiresPasswordConfirmation();
        });
        if ($needsConfirm && ! PasswordConfirmation::isRecent()) {
            $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.settings', ['category' => $this->category])));

            return;
        }

        $userId = auth()->id();
        $applied = $keys === [] ? [] : app(SettingsTransfer::class)->apply($this->importPayload, $keys, is_int($userId) ? $userId : null);
        Audit::record('settings.imported', properties: ['keys' => $applied]);

        $this->resetImport();
        $this->dispatch('dk-drawer-close', name: 'settings-import');
        $this->dispatch('dk-toast', message: trans_choice('dk::settings.page.import_done', count($applied), ['count' => count($applied)]), type: 'success');
        $this->dispatch('dk-settings-reload');
    }

    public function resetImport(bool $keepFile = false): void
    {
        if (! $keepFile) {
            $this->importFile = null;
        }
        $this->importPayload = null;
        $this->importRows = [];
        $this->importSelected = [];
        $this->resetErrorBag('importFile');
    }

    public function render(): View
    {
        $categories = $this->categories();
        $current = $categories[$this->category] ?? reset($categories);

        return view('dk::admin.settings.page', [
            'categories' => $categories,
            'current' => $current,
            'cards' => app(SettingsRegistry::class)->cardsFor($current, auth()->user()),
            'results' => mb_strlen(trim($this->search)) >= 2
                ? array_slice(app(SettingsRegistry::class)->search($this->search, Locales::active(), auth()->user()), 0, 12)
                : [],
        ]);
    }

    private function canAccessKey(string $key): bool
    {
        $registry = app(SettingsRegistry::class);
        [$category, $card] = array_pad(explode('.', $key, 3), 2, '');
        $categoryDef = $registry->getCategory($category);
        $cardDef = $categoryDef?->getCard($card);

        return $categoryDef !== null && $cardDef !== null && $registry->canAccessCard($categoryDef, $cardDef, auth()->user());
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        return app(SettingsRegistry::class)->categories(auth()->user(), filter: true);
    }
}
