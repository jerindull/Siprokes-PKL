<?php

namespace App\Filament\Imports;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Validation\ValidationException;

/**
 * Import data dari file CSV.
 *
 * Format kolom: indikator, puskesmas, tahun, nilai
 *  - indikator : nama indikator persis seperti di menu "Indikator"
 *  - puskesmas : nama puskesmas (kosongkan untuk indikator tingkat kota)
 *  - tahun     : misalnya 2025
 *  - nilai     : angka tanpa titik ribuan, misalnya 17531
 *
 * Kalau data dengan indikator + puskesmas + tahun yang sama sudah ada,
 * nilainya akan DIPERBARUI (tidak dobel).
 */
class DataKesehatanImporter extends Importer
{
    protected static ?string $model = DataKesehatan::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('indikator')
                ->label('Indikator')
                ->relationship(resolveUsing: fn (?string $state) => self::cariIndikator($state))
                ->requiredMapping()
                ->rules(['required'])
                ->example('Lahir Hidup'),

            ImportColumn::make('puskesmas')
                ->label('Puskesmas')
                ->relationship(resolveUsing: fn (?string $state) => self::cariPuskesmas($state))
                ->example('Kedungmundu'),

            ImportColumn::make('tahun')
                ->label('Tahun')
                ->requiredMapping()
                ->integer()
                ->rules(['required', 'integer', 'between:2000,2100'])
                ->example('2025'),

            ImportColumn::make('nilai')
                ->label('Nilai')
                ->requiredMapping()
                ->numeric()
                ->castStateUsing(function (?string $originalState) {
                    // Terima format Indonesia: "1.950" atau "1.950,5"
                    $v = trim((string) $originalState);
                    if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $v) || str_contains($v, ',')) {
                        $v = str_replace(['.', ','], ['', '.'], $v);
                    }

                    return is_numeric($v) ? (float) $v : $originalState;
                })
                ->rules(['required', 'numeric', 'min:0'])
                ->example('1326'),
        ];
    }

    /**
     * Daftar indikator dan puskesmas dibaca sekali per import, bukan sekali per baris.
     * Satu tahun data berisi ±5.000 baris, jadi ini menghemat ±17.000 query (NFR-01: impor satu tahun < 30 detik).
     *
     * @var array{indikator: array<string, Indikator>, puskesmas: array<string, Puskesmas>}|null
     */
    private static ?array $daftar = null;

    private static function daftar(): array
    {
        return self::$daftar ??= [
            'indikator' => Indikator::all()->keyBy(fn ($i) => mb_strtolower(trim($i->nama)))->all(),
            'puskesmas' => Puskesmas::all()->keyBy(fn ($p) => mb_strtolower(trim($p->nama)))->all(),
        ];
    }

    /** Pencarian nama tidak membedakan huruf besar/kecil, sama seperti pencarian database sebelumnya. */
    public static function cariIndikator(?string $nama): ?Indikator
    {
        return self::daftar()['indikator'][mb_strtolower(trim((string) $nama))] ?? null;
    }

    public static function cariPuskesmas(?string $nama): ?Puskesmas
    {
        $nama = trim((string) $nama);

        return $nama === '' ? null : (self::daftar()['puskesmas'][mb_strtolower($nama)] ?? null);
    }

    /** Daftar dibaca ulang di awal setiap potongan import, supaya indikator/puskesmas yang baru ditambah ikut dikenali. */
    public function __construct(Import $import, array $columnMap, array $options)
    {
        parent::__construct($import, $columnMap, $options);
        self::$daftar = null;
    }

    /** Cari data lama (indikator + puskesmas + tahun) supaya upload ulang = update. */
    public function resolveRecord(): ?DataKesehatan
    {
        $indikator = self::cariIndikator($this->data['indikator'] ?? null);
        $puskesmas = self::cariPuskesmas($this->data['puskesmas'] ?? null);

        if (! $indikator || ! is_numeric($this->data['tahun'] ?? null)) {
            return new DataKesehatan(); // akan gagal di validasi dengan pesan yang jelas
        }

        return DataKesehatan::firstOrNew([
            'indikator_id' => $indikator->id,
            'puskesmas_id' => $puskesmas?->id,
            'tahun' => (int) $this->data['tahun'],
        ]);
    }

    /** Validasi tambahan: indikator per puskesmas wajib punya nama puskesmas, dan sebaliknya. */
    protected function afterValidate(): void
    {
        $indikator = self::cariIndikator($this->data['indikator'] ?? null);
        $adaPuskesmas = filled($this->data['puskesmas'] ?? null);

        if ($indikator?->isPerPuskesmas() && ! $adaPuskesmas) {
            throw ValidationException::withMessages([
                'puskesmas' => "Indikator \"{$indikator->nama}\" diisi per puskesmas, kolom puskesmas tidak boleh kosong.",
            ]);
        }

        if ($indikator && ! $indikator->isPerPuskesmas() && $adaPuskesmas) {
            throw ValidationException::withMessages([
                'puskesmas' => "Indikator \"{$indikator->nama}\" adalah data tingkat kota, kosongkan kolom puskesmas.",
            ]);
        }
    }

    public static function getCompletedNotificationTitle(Import $import): string
    {
        return 'Import data selesai';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = number_format($import->successful_rows, 0, ',', '.') . ' baris berhasil diimpor.';

        if ($gagal = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($gagal, 0, ',', '.') . ' baris gagal, unduh file baris gagal untuk melihat alasannya.';
        }

        // Ingatkan admin untuk memeriksa pola data yang tidak wajar setelah data baru masuk
        return $body . ' Buka menu Pemeriksaan Data untuk melihat data yang perlu dikonfirmasi.';
    }
}
