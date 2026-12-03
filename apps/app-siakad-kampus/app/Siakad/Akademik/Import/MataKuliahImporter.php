<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Import;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Support\ImportHelpers;
use Digitalku\Core\Localization\Locales;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Courses from Excel/CSV (migration from an old system): matched on program + code.
 * A single "SKS" column is enough; it becomes the lecture SKS when the parts are empty.
 */
class MataKuliahImporter extends Importer
{
    use ImportHelpers;

    private const PARTS = ['sks_tatap_muka', 'sks_praktikum', 'sks_lapangan', 'sks_simulasi'];

    public function key(): string
    {
        return 'siakad.matakuliah';
    }

    public function label(): string
    {
        return __('siakad::siakad.matakuliah.title');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.import.matakuliah_description');
    }

    public function permission(): ?string
    {
        return 'siakad.matakuliah.create';
    }

    /** Matched on program + code (the same code may exist in two programs), so no single key column. */
    public function supportsUpdate(): bool
    {
        return true;
    }

    public function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.matakuliah.'.$k);
        $h = fn (string $k, array $r = []) => __('siakad::siakad.import.'.$k, $r);
        $sks = fn (string $name) => ImportColumn::make($name)->label('SKS '.$t($name))->number()->rules(['integer', 'min:0', 'max:24']);

        return [
            ImportColumn::make('kode')->label($t('kode'))->required()->rules(['string', 'max:20'])->example('IF101')->aliases(['kode mk', 'kode matakuliah', 'code']),
            ImportColumn::make('nama')->label($t('nama'))->required()->rules(['string', 'max:150'])->example('Algoritma dan Pemrograman')->aliases(['nama mk', 'nama matakuliah', 'name']),
            ImportColumn::make('nama_en')->label($t('nama').' (English)')->rules(['string', 'max:150'])->example('Algorithms and Programming'),
            ImportColumn::make('prodi')->label(__('siakad::siakad.prodi.title'))->required()->rules([$this->prodiRule()])->example($this->exampleProdi())
                ->hint($h('prodi_hint'))->aliases(['kode prodi', 'program studi']),
            ImportColumn::make('sks')->label('SKS')->number()->rules(['integer', 'min:1', 'max:24'])->example('3')->hint($h('sks_hint')),
            $sks('sks_tatap_muka'),
            $sks('sks_praktikum'),
            $sks('sks_lapangan'),
            $sks('sks_simulasi'),
            ImportColumn::make('jenis')->label($t('jenis'))->rules([$this->choiceRule(MataKuliah::JENIS)])->example('wajib')
                ->hint($h('choices', ['values' => implode(', ', MataKuliah::JENIS)])),
            ImportColumn::make('deskripsi')->label($t('deskripsi'))->rules(['string', 'max:2000']),
            ImportColumn::make('aktif')->label(__('siakad::siakad.aktif'))->boolean()->example('Ya'),
        ];
    }

    /** @return list<string> */
    public function instructions(): array
    {
        return [__('siakad::siakad.import.matakuliah_note'), $this->prodiList()];
    }

    public function find(array $row): ?Model
    {
        $prodi = $this->prodiId($row['prodi'] ?? null);
        $kode = is_scalar($row['kode'] ?? null) ? trim((string) $row['kode']) : '';

        return $prodi === null || $kode === '' ? null : MataKuliah::query()->where('prodi_id', $prodi)->where('kode', $kode)->first();
    }

    public function rules(array $row, ?Model $existing): array
    {
        $parts = array_sum(array_map(fn (string $p) => (int) ($row[$p] ?? 0), self::PARTS));

        return ['sks' => [Rule::requiredIf($existing === null && $parts === 0)]];
    }

    public function create(array $row): void
    {
        $mk = new MataKuliah;
        $mk->fill(['jenis' => 'wajib', 'aktif' => true, ...$this->attributes($row, null)])->save();
    }

    public function update(Model $record, array $row): void
    {
        /** @var MataKuliah $record */
        $record->fill($this->attributes($row, $record))->save();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row, ?MataKuliah $existing): array
    {
        $values = self::filled([
            'prodi_id' => $this->prodiId($row['prodi'] ?? null),
            'kode' => trim((string) $row['kode']),
            'jenis' => $this->choice($row['jenis'] ?? null, MataKuliah::JENIS),
            'deskripsi' => $row['deskripsi'] ?? null,
            'aktif' => $row['aktif'] ?? null,
        ]);

        $nama = $existing?->getTranslations('nama') ?? [];
        $nama[Locales::default()] = (string) $row['nama'];
        if (filled($row['nama_en'] ?? null)) {
            $nama['en'] = (string) $row['nama_en'];
        }
        $values['nama'] = $nama;

        $parts = array_filter(array_intersect_key($row, array_flip(self::PARTS)), fn ($v) => $v !== null && $v !== '');
        if ($parts !== []) {
            foreach (self::PARTS as $p) {
                $values[$p] = (int) ($parts[$p] ?? 0);
            }
        } elseif (filled($row['sks'] ?? null)) {
            $values = [...$values, 'sks_tatap_muka' => (int) $row['sks'], 'sks_praktikum' => 0, 'sks_lapangan' => 0, 'sks_simulasi' => 0];
        }

        return $values;
    }
}
