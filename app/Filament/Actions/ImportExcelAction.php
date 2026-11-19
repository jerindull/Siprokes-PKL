<?php

namespace App\Filament\Actions;

use App\Models\Indikator;
use App\Models\Puskesmas;
use App\Support\BacaXlsx;
use App\Support\KonversiTableau;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ImportAction;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Tombol "Import Excel": hanya menerima file Microsoft Excel (.xlsx), dalam dua bentuk.
 *
 *  1. Template 4 kolom: indikator, puskesmas, tahun, nilai (sheet yang baris pertamanya berisi kolom "indikator").
 *  2. Spreadsheet asli Profil Kesehatan dari dashboard Tableau Dinkes (misalnya
 *     "Sheet1 (JUMLAH KELAHIRAN BAYI MENURUT ...)_Sheet1.xlsx"). File dikenali dari namanya, lalu diubah
 *     ke 4 kolom oleh App\Support\KonversiTableau dengan aturan yang sama seperti skrip konversi awal.
 *
 * Kedua bentuk diubah menjadi tabel 4 kolom di memori, lalu diproses oleh mesin import Filament seperti biasa:
 * pencocokan kolom, validasi tiap baris di DataKesehatanImporter, upload ulang = memperbarui, dan notifikasi hasil.
 */
class ImportExcelAction extends ImportAction
{
    protected function setUp(): void
    {
        parent::setUp();

        // 1.000 baris per potongan (bawaan Filament 100): lebih sedikit job, impor satu tahun lebih cepat
        $this->chunkSize(1000);

        // Formulir bawaan Filament dipakai apa adanya; kolom file diubah agar hanya menerima .xlsx
        $formAsli = $this->form;
        $this->form(function (ImportAction $action) use ($formAsli): array {
            $isi = $action->evaluate($formAsli);
            foreach ($isi as $komponen) {
                if ($komponen instanceof FileUpload && $komponen->getName() === 'file') {
                    $komponen
                        ->label('File Excel (.xlsx)')
                        ->placeholder('Seret file Excel (.xlsx) ke sini, atau klik untuk memilih')
                        ->helperText('Bisa berupa template 4 kolom (indikator, puskesmas, tahun, nilai) atau spreadsheet Profil Kesehatan dari Tableau Dinkes dengan nama file aslinya.');

                    // Aturan "mimetypes" bawaan dilepas: PHP di Windows sering salah mengenali jenis file .xlsx,
                    // sehingga file yang benar ikut ditolak. Pemeriksaannya diganti getFileValidationRules():
                    // ekstensi harus .xlsx dan isi file harus benar-benar bisa dibuka sebagai Excel.
                    // Penyaring jenis file di browser juga dilepas, supaya file yang salah (misalnya CSV) ditolak dengan
                    // pesan yang jelas dari server, bukan daftar jenis file yang membingungkan.
                    (function () {
                        $this->rules = [];
                        $this->acceptedFileTypes = null;
                    })->call($komponen);
                    $komponen->rules($action->getFileValidationRules());
                }
            }

            return $isi;
        });

        // Tautan contoh di jendela import: template Excel, bukan CSV bawaan Filament
        $this->registerModalActions([
            Action::make('downloadExample')
                ->label('Unduh template Excel (.xlsx)')
                ->link()
                ->action(fn () => response()->download(self::buatTemplate(), 'template-import-siprokes.xlsx')->deleteFileAfterSend()),
        ]);
    }

    /**
     * Aturan file bawaan Filament hanya untuk CSV; diganti: hanya .xlsx, dan isinya harus bisa dibaca.
     * Pesan kesalahan ditampilkan apa adanya ke admin (Filament sendiri diam saja kalau file gagal dibaca).
     */
    public function getFileValidationRules(): array
    {
        $aturan = array_map(
            fn ($r) => is_string($r) && str_starts_with($r, 'extensions:') ? 'extensions:xlsx,xls,csv' : $r,
            parent::getFileValidationRules(),
        );

        // Dibungkus fn (): Closure karena Filament mengevaluasi closure aturan lebih dulu
        array_unshift($aturan, fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
            if (! $value instanceof TemporaryUploadedFile) {
                return;
            }
            $ekstensi = self::ekstensi($value);
            if ($ekstensi === 'csv') {
                $fail('File CSV tidak diterima lagi. Buka file di Excel lalu simpan sebagai Excel Workbook (.xlsx).');
            } elseif ($ekstensi === 'xls') {
                $fail('File .xls (Excel 97-2003) belum didukung. Buka file di Excel lalu simpan ulang sebagai .xlsx.');
            } elseif ($ekstensi !== 'xlsx') {
                $fail('Hanya file Microsoft Excel (.xlsx) yang diterima.');
            } else {
                try {
                    fclose(self::keTabel($value));
                } catch (\Throwable $e) {
                    $fail('File Excel tidak bisa diproses: ' . $e->getMessage());
                }
            }
        });

        return $aturan;
    }

    public function getUploadedFileStream(TemporaryUploadedFile $file)
    {
        try {
            return self::keTabel($file);
        } catch (\Throwable) {
            return false; // alasannya sudah ditampilkan oleh aturan validasi di atas
        }
    }

    public static function ekstensi(TemporaryUploadedFile $file): string
    {
        return strtolower(pathinfo(self::namaAsli($file), PATHINFO_EXTENSION));
    }

    /** Nama asli file (nama panjang spreadsheet Tableau disimpan terpisah, lihat UnggahFileLivewire). */
    public static function namaAsli(TemporaryUploadedFile $file): string
    {
        return \App\Http\Controllers\UnggahFileLivewire::namaAsli($file);
    }

    /** @return resource tabel 4 kolom (indikator, puskesmas, tahun, nilai) dalam format CSV di memori */
    public static function keTabel(TemporaryUploadedFile $file)
    {
        if (self::ekstensi($file) !== 'xlsx') {
            throw new \RuntimeException('hanya file .xlsx yang diterima.');
        }

        return self::xlsxKeTabel($file->getRealPath(), self::namaAsli($file));
    }

    /**
     * Ubah file .xlsx menjadi tabel 4 kolom.
     * - Ada sheet yang baris pertamanya memuat kolom "indikator" → template 4 kolom, dipakai apa adanya.
     * - Tidak ada → dianggap spreadsheet Tableau Dinkes dan dikonversi menurut nama filenya.
     *
     * @return resource
     *
     * @throws \RuntimeException kalau file tidak bisa dibaca atau tidak dikenali (pesannya ditampilkan ke admin)
     */
    public static function xlsxKeTabel(string $path, string $namaFile)
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('ekstensi PHP "zip" belum aktif. Buka php.ini, hapus tanda ; di depan baris extension=zip, lalu jalankan ulang.');
        }

        $sheets = BacaXlsx::baca($path);
        $baris = self::sheetTemplate($sheets) ?? self::dariTableau($namaFile, $sheets);

        $stream = fopen('php://temp', 'r+');
        foreach ($baris as $b) {
            fputcsv($stream, array_map([self::class, 'teks'], $b), ',', '"', '');
        }
        rewind($stream);

        return $stream;
    }

    /** Sheet template 4 kolom (baris kosong dibuang), atau null kalau tidak ada. */
    private static function sheetTemplate(array $sheets): ?array
    {
        foreach ($sheets as $isi) {
            $isi = array_values(array_filter($isi, fn ($r) => implode('', array_map([self::class, 'teks'], $r)) !== ''));
            if ($isi && in_array('indikator', array_map(fn ($k) => strtolower(trim((string) $k)), $isi[0]), true)) {
                return $isi;
            }
        }

        return null;
    }

    private static function dariTableau(string $namaFile, array $sheets): array
    {
        $hasil = KonversiTableau::konversi($namaFile, $sheets[0] ?? [], Puskesmas::pluck('nama')->all());

        // Indikator yang nilainya 0 dan tidak terdaftar dilewati (dulu dibuang saat konversi awal karena selalu 0).
        // Indikator tidak terdaftar yang nilainya bukan 0 tetap diteruskan, supaya admin melihatnya sebagai baris gagal.
        $terdaftar = array_flip(Indikator::pluck('nama')->all());
        $baris = array_filter($hasil['baris'], fn ($b) => isset($terdaftar[$b[0]]) || $b[3] != 0);
        if (! $baris) {
            throw new \RuntimeException("file \"{$namaFile}\" dikenali, tetapi tidak berisi data yang bisa dimasukkan.");
        }

        return [['indikator', 'puskesmas', 'tahun', 'nilai'], ...array_values($baris)];
    }

    /** Template Excel berisi judul kolom dan beberapa contoh baris. */
    public static function buatTemplate(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['indikator', 'puskesmas', 'tahun', 'nilai'], (new Style)->setFontBold()));
        foreach ([['Lahir Hidup', 'Kedungmundu', 2025, 1326], ['Lahir Hidup', 'Bangetayu', 2025, 1306], ['Apotek', '', 2025, 420]] as $b) {
            $writer->addRow(Row::fromValues($b));
        }
        $writer->close();

        return $path;
    }

    /**
     * Isi sel → teks. Angka bulat ditulis tanpa desimal. Angka desimal ditulis dengan koma (12,5),
     * karena importer membaca "12.345" sebagai format ribuan Indonesia (dua belas ribu). Tanggal ditulis tahunnya saja.
     */
    private static function teks(mixed $sel): string
    {
        return match (true) {
            $sel === null => '',
            is_bool($sel) => $sel ? '1' : '0',
            is_int($sel) => (string) $sel,
            is_float($sel) => floor($sel) == $sel && abs($sel) < 1e15 ? sprintf('%.0f', $sel) : rtrim(rtrim(number_format($sel, 6, ',', ''), '0'), ','),
            $sel instanceof \DateTimeInterface => $sel->format('Y'),
            default => trim((string) $sel),
        };
    }
}
