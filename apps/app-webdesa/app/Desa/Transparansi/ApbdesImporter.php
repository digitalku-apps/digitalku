<?php

declare(strict_types=1);

namespace App\Desa\Transparansi;

use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;

/**
 * APBDes lines from Excel/CSV (spec 50 §8). A missing fiscal year is created as a draft;
 * in "add + update" mode a line is matched on year + kind + code.
 */
class ApbdesImporter extends Importer
{
    public function key(): string
    {
        return 'desa.apbdes';
    }

    public function label(): string
    {
        return __('desa::desa.apbdes.impor_label');
    }

    public function description(): ?string
    {
        return __('desa::desa.apbdes.impor_deskripsi');
    }

    public function permission(): ?string
    {
        return 'desa.apbdes.create';
    }

    public function columns(): array
    {
        $t = fn (string $k) => 'desa::desa.apbdes.'.$k;

        return [
            ImportColumn::make('tahun')->label($t('tahun'))->required()->number()->rules(['integer', 'min:2000', 'max:2100'])->example('2026')->aliases(['tahun anggaran', 'year']),
            ImportColumn::make('jenis')->label($t('jenis'))->required()->rules(['string', 'max:60'])->example('Belanja')->hint($t('impor_jenis_hint'))->aliases(['type', 'kind']),
            ImportColumn::make('kode')->label($t('kode'))->rules(['nullable', 'string', 'max:30'])->example('2.1.1')->aliases(['kode rekening', 'code']),
            ImportColumn::make('kelompok')->label($t('kelompok'))->required()->rules(['string', 'max:150'])->example('Bidang Pembangunan Desa')->aliases(['bidang', 'group']),
            ImportColumn::make('uraian')->label($t('uraian'))->required()->rules(['string', 'max:255'])->example('Pengaspalan jalan dusun')->aliases(['description']),
            ImportColumn::make('anggaran')->label($t('anggaran'))->required()->number()->rules(['numeric', 'min:0', 'max:9999999999999'])->example('150000000')->aliases(['pagu', 'budget']),
            ImportColumn::make('realisasi')->label($t('realisasi'))->number()->rules(['nullable', 'numeric', 'min:0', 'max:9999999999999'])->example('120000000')->aliases(['realization']),
        ];
    }

    public function instructions(): array
    {
        return [__('desa::desa.apbdes.impor_instruksi_jenis'), __('desa::desa.apbdes.impor_instruksi_tahun')];
    }

    public function keyColumn(): ?string
    {
        return 'kode';
    }

    public function authorizeRow(array $row, ?Model $existing): ?string
    {
        return ApbdesBaris::jenisDari($row['jenis'] ?? null) === null ? __('desa::desa.apbdes.impor_jenis_salah') : null;
    }

    public function find(array $row): ?Model
    {
        $kode = trim((string) ($row['kode'] ?? ''));
        $jenis = ApbdesBaris::jenisDari($row['jenis'] ?? null);
        if ($kode === '' || $jenis === null) {
            return null;
        }

        return ApbdesBaris::query()->where('kode', $kode)->where('jenis', $jenis)
            ->whereHas('apbdes', fn ($q) => $q->where('tahun', (int) $row['tahun']))->first();
    }

    public function create(array $row): void
    {
        $apbdes = Apbdes::query()->firstOrCreate(['tahun' => (int) $row['tahun']], ['status' => 'rancangan', 'terbit' => false]);
        $apbdes->baris()->create($this->nilai($row));
    }

    public function update(Model $record, array $row): void
    {
        $record->update($this->nilai($row));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function nilai(array $row): array
    {
        $kode = trim((string) ($row['kode'] ?? ''));

        return [
            'jenis' => ApbdesBaris::jenisDari($row['jenis']),
            'kode' => $kode !== '' ? $kode : null,
            'kelompok' => trim((string) $row['kelompok']),
            'uraian' => trim((string) $row['uraian']),
            'anggaran' => (float) $row['anggaran'],
            'realisasi' => (float) ($row['realisasi'] ?? 0),
        ];
    }
}
