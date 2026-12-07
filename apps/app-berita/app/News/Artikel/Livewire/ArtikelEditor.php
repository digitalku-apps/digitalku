<?php

declare(strict_types=1);

namespace App\News\Artikel\Livewire;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Artikel\Models\Revision;
use App\News\Artikel\Redaksi;
use App\News\Support\Media;
use App\News\Support\Slug;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Closure;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Form;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Tab;
use Digitalku\Core\UI\Form\Tabs;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;

/** Full-page article editor with the editorial workflow in a side panel (spec 40 §4–5). */
class ArtikelEditor extends Form
{
    /** Opened by someone who may only read it (e.g. a writer's own published article). */
    #[Locked]
    public bool $readOnly = false;

    public string $catatan = '';

    /** The last save created the article (→ go to its edit URL). */
    private bool $baru = false;

    public function mount(string|int|null $id = null): void
    {
        $u = $this->user();
        if ($id === null) {
            abort_unless($u->can('news.artikel.create'), 403);
        } else {
            $a = Article::query()->findOrFail($id);
            abort_unless($this->redaksi()->bolehLihat($u, $a), 403);
            $this->readOnly = ! $this->redaksi()->bolehSunting($u, $a);
            if (! $this->readOnly && $this->redaksi()->pemegangKunci($a, $u) === null) {
                $this->redaksi()->kunci($a, $u);
            }
        }
        parent::mount($id);
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.artikel.'.$k);
        $u = $this->user();
        $article = $this->article();
        $slugUnik = function (string $attribute, mixed $value, Closure $fail) {
            if (is_string($value) && $value !== '' && $this->redaksi()->slugTerpakai($value, $this->recordId !== null ? (int) $this->recordId : null)) {
                $fail(__('news::news.artikel.slug_terpakai'));
            }
        };

        $klasifikasi = [
            Field::multiselect('categories')->label($t('rubrik_tambahan'))->help($t('rubrik_tambahan_help'))->options(fn () => Category::options())
                ->rules(['nullable', 'array']),
            Field::multiselect('tags')->label($t('tag'))->searchable()->options(fn () => Tag::query()->orderBy('nama')->pluck('nama', 'id')->all())
                ->rules(['nullable', 'array']),
        ];
        if ($u->can('news.tag.create')) {
            $klasifikasi[] = Field::text('tag_baru')->label($t('tag_baru'))->help($t('tag_baru_help'))->rules(['nullable', 'string', 'max:500']);
        }
        $klasifikasi[] = Field::multiselect('topics')->label($t('topik'))->options(fn () => Topic::query()->orderBy('judul')->pluck('judul', 'id')->all())
            ->rules(['nullable', 'array']);
        if ($u->can('news.artikel.semua')) {
            $klasifikasi[] = Field::select('author_id')->label($t('penulis'))->searchable()->options(fn () => $this->penulisOptions())
                ->rules(['nullable', 'integer', 'exists:users,id']);
        }
        $klasifikasi[] = Field::text('byline_tamu')->label($t('byline_tamu'))->help($t('byline_tamu_help'))->rules(['nullable', 'max:100']);
        $klasifikasi[] = Field::text('dateline')->label($t('dateline'))->help($t('dateline_help'))->rules(['nullable', 'max:100']);
        $klasifikasi[] = Grid::make(2, [
            Field::text('sumber')->label($t('sumber'))->rules(['nullable', 'max:150']),
            Field::url('sumber_url')->label($t('sumber_url'))->rules(['nullable', 'url:http,https', 'max:500']),
        ]);

        $opsi = [
            Field::text('judul_seo')->label($t('judul_seo'))->help($t('judul_seo_help'))->rules(['nullable', 'max:200']),
            Field::text('slug')->label($t('slug'))->help($t('slug_help'))->rules(['nullable', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slugUnik]),
        ];
        if ($this->redaksi()->bolehTerbit($u, $article)) {
            $opsi[] = Field::datetime('diterbitkan_at')->label($t('waktu_terbit'))->help($t('waktu_terbit_help'))->rules(['nullable', 'date']);
        }
        $opsi[] = Grid::make(2, [
            Field::toggle('komentar')->label($t('komentar'))->default(true),
            Field::toggle('noindex')->label($t('noindex'))->help($t('noindex_help'))->default(false),
        ]);
        if ($u->can('news.artikel.penanda')) {
            $opsi[] = Grid::make(2, [
                Field::toggle('headline')->label($t('headline'))->help($t('headline_help')),
                Field::toggle('breaking')->label($t('breaking'))->help($t('breaking_help')),
                Field::toggle('pilihan')->label($t('pilihan'))->help($t('pilihan_help')),
                Field::toggle('disematkan')->label($t('disematkan'))->help($t('disematkan_help')),
            ]);
        }

        return [Tabs::make([
            Tab::make($t('tab.konten'), [
                Field::radio('tipe')->label($t('tipe'))->options(collect(Article::TIPE)->mapWithKeys(fn ($k) => [$k => $t('tipe_'.$k)])->all())
                    ->default(Article::STANDAR)->required()->rules(['in:'.implode(',', Article::TIPE)]),
                Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
                Field::select('category_id')->label($t('rubrik'))->required()->searchable()->options(fn () => Category::options())
                    ->rules(['integer', 'exists:news_categories,id']),
                Field::textarea('ringkasan')->label($t('ringkasan'))->help($t('ringkasan_help'))->rows(3)->rules(['nullable', 'max:500']),
                Field::url('video_url')->label($t('video_url'))->help($t('video_url_help'))->visibleWhen('tipe', Article::VIDEO)
                    ->rules(['required', 'url:https', 'max:500', 'regex:#^https://(www\.)?(youtube\.com|youtu\.be|vimeo\.com)/#']),
                (new Field('galeri', 'galeri'))->label($t('galeri'))->help($t('galeri_help'))->visibleWhen('tipe', Article::FOTO)
                    ->component('news::form.galeri')->rules(['nullable', 'array', 'max:60']),
                Field::editor('isi')->label($t('isi'))->rules(['nullable', 'string', 'max:400000']),
            ]),
            Tab::make($t('tab.media'), [
                Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Article::DISK, 'berita/artikel')->maxSize(4096)->mediaPicker(),
                Field::text('gambar_keterangan')->label($t('gambar_keterangan'))->rules(['nullable', 'max:300']),
                Field::text('gambar_kredit')->label($t('gambar_kredit'))->help($t('gambar_kredit_help'))->rules(['nullable', 'max:150']),
            ]),
            Tab::make($t('tab.klasifikasi'), $klasifikasi),
            Tab::make($t('tab.opsi'), $opsi),
        ])];
    }

    protected function load(string|int $id): array
    {
        $a = Article::query()->with(['categories:id', 'tags:id', 'topics:id'])->findOrFail($id);
        $values = $a->attributesToArray();
        $values['diterbitkan_at'] = $a->diterbitkan_at;
        $values['categories'] = $a->categories->pluck('id')->map(fn ($v) => (string) $v)->all();
        $values['tags'] = $a->tags->pluck('id')->map(fn ($v) => (string) $v)->all();
        $values['topics'] = $a->topics->pluck('id')->map(fn ($v) => (string) $v)->all();
        // Files stored on our disk are shown by URL; galeri() turns them back into paths on save.
        $values['galeri'] = array_map(fn (array $g) => ['url' => (string) Media::url($g['url'], Article::DISK)] + $g, $a->galeri ?? []);

        return $values;
    }

    /** "Save" keeps the current status. */
    protected function save(array $data): mixed
    {
        $a = $this->persist($data);
        $this->baru = $this->recordId === null;
        $this->recordId = $a->id;

        return $a;
    }

    protected function savedMessage(): string
    {
        return __('news::news.artikel.tersimpan');
    }

    protected function afterSave(): void
    {
        parent::afterSave();
        $this->sesudahSimpan();
    }

    public function kirim(): void
    {
        $a = $this->simpanDulu();
        abort_unless(in_array($a->status, [Article::DRAF], true), 403);
        $this->redaksi()->kirimReview($a, $this->user());
        $this->selesai('news::news.artikel.terkirim');
    }

    public function terbit(): void
    {
        $a = $this->simpanDulu();
        abort_unless($this->redaksi()->bolehTerbit($this->user(), $a), 403);
        $waktu = ($this->data['diterbitkan_at'] ?? null) ? Carbon::parse((string) $this->data['diterbitkan_at'], (string) preference('general.regional.timezone', null, config('app.timezone')))->timezone(config('app.timezone')) : null;
        $this->redaksi()->terbitkan($a, $this->user(), $waktu);
        $this->selesai($a->diterbitkan_at?->isFuture() ? 'news::news.artikel.terjadwal' : 'news::news.artikel.diterbitkan');
    }

    public function kembalikan(): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:2000']], [], ['catatan' => __('news::news.artikel.catatan')]);
        $a = $this->article();
        abort_unless($a !== null && $a->status === Article::REVIEW && $this->user()->can('news.artikel.terbit'), 403);
        $this->redaksi()->kembalikan($a, $this->user(), trim($this->catatan));
        $this->catatan = '';
        $this->selesai('news::news.artikel.dikembalikan');
    }

    public function tarik(): void
    {
        $a = $this->article();
        abort_unless($a !== null && $a->status === Article::TERBIT && $this->redaksi()->bolehTerbit($this->user(), $a), 403);
        $this->redaksi()->tarik($a, $this->user());
        $this->selesai('news::news.artikel.ditarik');
    }

    public function arsipkan(): void
    {
        $a = $this->article();
        abort_unless($a !== null && $a->status === Article::TERBIT && $this->user()->can('news.artikel.terbit'), 403);
        $this->redaksi()->arsipkan($a, $this->user());
        $this->selesai('news::news.artikel.diarsipkan');
    }

    public function tambahCatatan(): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:2000']], [], ['catatan' => __('news::news.artikel.catatan')]);
        $a = $this->article();
        abort_unless($a !== null && $this->redaksi()->bolehLihat($this->user(), $a), 403);
        $this->redaksi()->catat($a, $this->user(), trim($this->catatan));
        $this->catatan = '';
    }

    public function pulihkan(int $revisi): void
    {
        $a = $this->article();
        abort_unless($a !== null && ! $this->readOnly && $this->redaksi()->bolehSunting($this->user(), $a), 403);
        $this->redaksi()->pulihkan($a, Revision::query()->where('article_id', $a->id)->findOrFail($revisi), $this->user());
        $this->fillForm($a->id);
        $this->dispatch('dk-toast', message: __('news::news.artikel.dipulihkan'), type: 'success');
    }

    /** Keep the edit lock while the page stays open (wire:poll). */
    public function denyut(): void
    {
        $a = $this->article();
        if ($a !== null && ! $this->readOnly && $this->redaksi()->pemegangKunci($a, $this->user()) === null) {
            $this->redaksi()->kunci($a, $this->user());
        }
    }

    public function ambilAlih(): void
    {
        $a = $this->article();
        abort_unless($a !== null && ! $this->readOnly, 403);
        $this->redaksi()->kunci($a, $this->user());
    }

    public function render(): View
    {
        $a = $this->article()?->load(['notes.user', 'revisions.user', 'author', 'editor']);
        $u = $this->user();

        return view('news::livewire.artikel-editor', $this->viewData() + [
            'artikel' => $a,
            'pemegangKunci' => $a !== null && ! $this->readOnly ? $this->redaksi()->pemegangKunci($a, $u) : null,
            'boleh' => [
                'kirim' => ! $this->readOnly && ($a === null || $a->status === Article::DRAF),
                'terbit' => ! $this->readOnly && $this->redaksi()->bolehTerbit($u, $a) && ($a === null || $a->status !== Article::ARSIP || $u->can('news.artikel.terbit')),
                'kembalikan' => $a !== null && $a->status === Article::REVIEW && $u->can('news.artikel.terbit'),
                'tarik' => $a !== null && $a->status === Article::TERBIT && $this->redaksi()->bolehTerbit($u, $a),
                'arsip' => $a !== null && $a->status === Article::TERBIT && $u->can('news.artikel.terbit'),
                'pulihkan' => $a !== null && ! $this->readOnly,
            ],
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function persist(array $data): Article
    {
        abort_if($this->readOnly, 403);
        $u = $this->user();
        $a = $this->article() ?? new Article;
        abort_unless($a->exists ? $this->redaksi()->bolehSunting($u, $a) : $u->can('news.artikel.create'), 403);

        $relasi = [
            'categories' => $this->ids($data['categories'] ?? []),
            'tags' => [...$this->ids($data['tags'] ?? []), ...$this->tagBaru((string) ($data['tag_baru'] ?? ''))],
            'topics' => $this->ids($data['topics'] ?? []),
        ];
        unset($data['categories'], $data['tags'], $data['topics'], $data['tag_baru']);
        if (array_key_exists('galeri', $data)) {
            $data['galeri'] = $this->galeri($data['galeri']);
        }
        // Publication time is set through the workflow (terbit()), not by saving.
        unset($data['diterbitkan_at']);
        if (! $u->can('news.artikel.penanda')) {
            unset($data['headline'], $data['breaking'], $data['pilihan'], $data['disematkan']);
        }
        if (array_key_exists('gambar', $data) && $a->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($a->getOriginal('gambar'), Article::DISK);
        }

        return $this->redaksi()->simpan($a, $data, $relasi, $u);
    }

    private function simpanDulu(): Article
    {
        $this->validate();
        $a = $this->persist($this->formValues());
        $this->uploads = [];
        $this->recordId = $a->id;

        return $a;
    }

    private function sesudahSimpan(): void
    {
        $a = $this->article();
        if ($a === null) {
            return;
        }
        if ($this->baru) {
            $this->redirectRoute('dk.news.admin.artikel.edit', $a->id, navigate: false);

            return;
        }
        $this->fillForm($a->id);
    }

    private function selesai(string $pesan): void
    {
        $this->dispatch('dk-toast', message: __($pesan), type: 'success');
        $a = $this->article();
        if ($a !== null) {
            $this->redirectRoute('dk.news.admin.artikel.edit', $a->id, navigate: false);
        }
    }

    private function article(): ?Article
    {
        return $this->recordId !== null ? Article::query()->find($this->recordId) : null;
    }

    /** @return list<int> */
    private function ids(mixed $values): array
    {
        return array_values(array_unique(array_map('intval', array_filter((array) $values, fn ($v) => is_numeric($v)))));
    }

    /**
     * Comma-separated new tags; existing names are reused.
     *
     * @return list<int>
     */
    private function tagBaru(string $input): array
    {
        if (trim($input) === '' || ! $this->user()->can('news.tag.create')) {
            return [];
        }
        $ids = [];
        foreach (array_unique(array_filter(array_map(fn ($s) => mb_substr(trim($s), 0, 80), explode(',', $input)))) as $nama) {
            $tag = Tag::query()->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first()
                ?? Tag::query()->create(['nama' => $nama, 'slug' => Slug::unique(Tag::class, $nama, null, 'tag', 90)]);
            $ids[] = $tag->id;
        }

        return $ids;
    }

    /** @return list<array{url: string, keterangan: string|null}>|null */
    private function galeri(mixed $items): ?array
    {
        $out = [];
        $disk = Storage::disk(Article::DISK)->url('');
        foreach ((array) $items as $item) {
            $url = is_array($item) ? trim((string) ($item['url'] ?? '')) : '';
            if ($disk !== '' && str_starts_with($url, $disk) && ! str_contains($url, '..')) {
                $out[] = ['url' => mb_substr(substr($url, strlen($disk)), 0, 2000), 'keterangan' => mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 300) ?: null];
            } elseif ($url !== '' && (MediaPicker::isUrl($url) || str_starts_with($url, '/'))) {
                $out[] = ['url' => mb_substr($url, 0, 2000), 'keterangan' => mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 300) ?: null];
            }
        }

        return $out ?: null;
    }

    /** @return array<int, string> */
    private function penulisOptions(): array
    {
        return User::query()->whereHas('roles')->orderBy('name')->get()
            ->filter(fn (User $u) => $u->can('news.artikel.create'))
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name])->all();
    }

    private function redaksi(): Redaksi
    {
        return app(Redaksi::class);
    }

    private function user(): User
    {
        $u = auth()->user();
        abort_unless($u instanceof User, 403);

        return $u;
    }
}
