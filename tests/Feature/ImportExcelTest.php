<?php

namespace Tests\Feature;

use App\Filament\Resources\DataKesehatanResource\Pages\ManageDataKesehatans;
use App\Models\DataKesehatan;
use App\Models\User;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/**
 * Import data lewat tombol "Import Excel" (hanya .xlsx): template 4 kolom dan spreadsheet asli Tableau Dinkes.
 * Aturan validasi tiap baris diuji di skenario Black Box UJ-29 s.d. UJ-41.
 */
class ImportExcelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** Buat file .xlsx sementara. $sheets = ['Nama sheet' => [[baris], ...]] */
    private function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'uji') . '.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $pertama = true;
        foreach ($sheets as $nama => $baris) {
            $sheet = $pertama ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($nama);
            $pertama = false;
            foreach ($baris as $b) {
                $writer->addRow(Row::fromValues($b));
            }
        }
        $writer->close();

        return $path;
    }

    private function impor(string $path, string $namaFile = 'uji.xlsx', ?string $jenisFile = null): Import
    {
        // Jenis file dibuat pendek: di mode tes Livewire menulis jenis file ke nama file sementara, dan jenis .xlsx
        // yang panjang membuat path di Windows melebihi ±260 karakter. Jenis file memang tidak dipakai untuk validasi.
        $file = UploadedFile::fake()->createWithContent($namaFile, file_get_contents($path))->mimeType($jenisFile ?? 'application/zip');
        $this->actingAs(User::where('email', 'admin@siprokes.test')->first());
        $uji = Livewire::test(ManageDataKesehatans::class)
            ->mountAction('import')
            ->set('mountedActionsData.0.file', $file);
        $this->assertSame([], $uji->errors()->all(), 'File ditolak: ' . implode(' | ', $uji->errors()->all()));
        $uji->callMountedAction();
        $this->assertSame([], $uji->errors()->all(), 'Import gagal: ' . implode(' | ', $uji->errors()->all()));

        return Import::latest('id')->first();
    }

    /** Pesan penolakan saat file dipilih. */
    private function tolak(UploadedFile $file): string
    {
        $this->actingAs(User::where('email', 'admin@siprokes.test')->first());
        $uji = Livewire::test(ManageDataKesehatans::class)->mountAction('import')->set('mountedActionsData.0.file', $file);

        return implode(' | ', $uji->errors()->all());
    }

    private function tableau(string $potongan): string
    {
        $cocok = array_values(array_filter(glob(base_path('contoh-excel/tableau/*/*.xlsx')), fn ($f) => str_contains(strtolower(basename($f)), strtolower($potongan))));
        $this->assertCount(1, $cocok, "file Tableau \"{$potongan}\"");

        return $cocok[0];
    }

    private function nilai(string $indikator, int $tahun, ?string $puskesmas = null): ?float
    {
        $v = DataKesehatan::where('tahun', $tahun)
            ->whereHas('indikator', fn ($q) => $q->where('nama', $indikator))
            ->when($puskesmas, fn ($q) => $q->whereHas('puskesmas', fn ($p) => $p->where('nama', $puskesmas)))
            ->when(! $puskesmas, fn ($q) => $q->whereNull('puskesmas_id'))
            ->value('nilai');

        return $v === null ? null : (float) $v;
    }

    public function test_impor_xlsx_dengan_angka_dan_teks(): void
    {
        $import = $this->impor($this->xlsx(['Data' => [
            ['indikator', 'puskesmas', 'tahun', 'nilai'],
            ['Lahir Hidup', 'Kedungmundu', 2026, 1326],          // angka Excel
            ['Lahir Hidup', 'Bangetayu', 2026, '1.306'],         // teks format Indonesia
            ['Apotek', null, 2026, 425],                         // tingkat kota, puskesmas kosong
            [null, null, null, null],                            // baris kosong dilewati
            ['Anggaran APBD Kab/Kota', null, 2026, 12.5],        // angka desimal tidak boleh terbaca 125
        ]]));

        $this->assertSame(4, $import->total_rows);
        $this->assertSame(4, $import->successful_rows);
        $this->assertSame(1326.0, $this->nilai('Lahir Hidup', 2026, 'Kedungmundu'));
        $this->assertSame(1306.0, $this->nilai('Lahir Hidup', 2026, 'Bangetayu'));
        $this->assertSame(425.0, $this->nilai('Apotek', 2026));
        $this->assertSame(12.5, $this->nilai('Anggaran APBD Kab/Kota', 2026));
    }

    public function test_memakai_sheet_yang_berisi_kolom_indikator(): void
    {
        $import = $this->impor($this->xlsx([
            'Catatan' => [['Data Profil Kesehatan 2026'], ['Disusun oleh petugas']],
            'Data' => [['Indikator', 'Puskesmas', 'Tahun', 'Nilai'], ['Lahir Hidup', 'Kedungmundu', 2026, 1400]],
        ]));

        $this->assertSame(1, $import->successful_rows);
        $this->assertSame(1400.0, $this->nilai('Lahir Hidup', 2026, 'Kedungmundu'));
    }

    public function test_baris_salah_di_excel_ditolak_beserta_alasannya(): void
    {
        $import = $this->impor($this->xlsx(['Data' => [
            ['indikator', 'puskesmas', 'tahun', 'nilai'],
            ['Lahir Hidup', 'Kedungmundu', 2026, 1326],
            ['Lahir Hidupp', 'Kedungmundu', 2026, 10],   // indikator salah ketik
            ['Lahir Hidup', 'Bangetayu', 2026, -5],      // nilai negatif
        ]]));

        $this->assertSame(3, $import->total_rows);
        $this->assertSame(1, $import->successful_rows);
        $this->assertSame(2, FailedImportRow::where('import_id', $import->id)->count());
    }

    public function test_impor_data_satu_tahun_dari_xlsx(): void
    {
        DataKesehatan::where('tahun', 2025)->delete();
        $import = $this->impor(base_path('contoh-excel/profil-kesehatan-2025.xlsx'), 'profil-kesehatan-2025.xlsx');

        $this->assertSame(4983, $import->successful_rows);
        $this->assertSame(17531.0, (float) DataKesehatan::where('tahun', 2025)
            ->whereHas('indikator', fn ($q) => $q->where('nama', 'Lahir Hidup'))->sum('nilai'));
    }

    /** File dari Microsoft Excel menyimpan teks di sharedStrings.xml dan bisa memakai awalan namespace (x:). */
    public function test_format_microsoft_excel_dengan_shared_strings(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'uji') . '.xlsx';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE);
        $ns = 'xmlns:x="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
        $zip->addFromString('xl/workbook.xml', "<x:workbook {$ns}><x:sheets><x:sheet name=\"Lembar1\" sheetId=\"1\" r:id=\"rId7\"/></x:sheets></x:workbook>");
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId7" Type="worksheet" Target="worksheets/data.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', "<x:sst {$ns}><x:si><x:t>indikator</x:t></x:si><x:si><x:t>puskesmas</x:t></x:si><x:si><x:t>tahun</x:t></x:si><x:si><x:t>nilai</x:t></x:si>"
            . '<x:si><x:r><x:t>Lahir </x:t></x:r><x:r><x:rPr><x:b/></x:rPr><x:t>Hidup</x:t></x:r></x:si><x:si><x:t>Kedungmundu</x:t></x:si></x:sst>');
        $zip->addFromString('xl/worksheets/data.xml', "<x:worksheet {$ns}><x:sheetData>"
            . '<x:row r="1"><x:c r="A1" t="s"><x:v>0</x:v></x:c><x:c r="B1" t="s"><x:v>1</x:v></x:c><x:c r="C1" t="s"><x:v>2</x:v></x:c><x:c r="D1" t="s"><x:v>3</x:v></x:c></x:row>'
            . '<x:row r="2"><x:c r="A2" t="s"><x:v>4</x:v></x:c><x:c r="B2" t="s"><x:v>5</x:v></x:c><x:c r="C2"><x:v>2026</x:v></x:c><x:c r="D2" s="3"><x:f>1000+333</x:f><x:v>1333</x:v></x:c></x:row>'
            . '<x:row r="4"><x:c r="A4" t="inlineStr"><x:is><x:t>Apotek</x:t></x:is></x:c><x:c r="C4"><x:v>2026</x:v></x:c><x:c r="D4"><x:v>431</x:v></x:c></x:row>'
            . '</x:sheetData></x:worksheet>');
        $zip->close();

        $import = $this->impor($path);

        $this->assertSame(2, $import->successful_rows);
        $this->assertSame(1333.0, $this->nilai('Lahir Hidup', 2026, 'Kedungmundu')); // hasil rumus dipakai
        $this->assertSame(431.0, $this->nilai('Apotek', 2026));                      // kolom puskesmas (B4) kosong
    }

    /** Di Windows, PHP kadang mengenali .xlsx sebagai jenis lain; file tetap harus diterima karena isinya benar. */
    public function test_xlsx_diterima_walau_jenis_file_dikenali_salah(): void
    {
        foreach (['application/octet-stream', 'application/x-zip-compressed', 'application/vnd.ms-office', 'text/plain'] as $i => $jenis) {
            $import = $this->impor($this->xlsx(['Data' => [['indikator', 'puskesmas', 'tahun', 'nilai'], ['Apotek', null, 2026, 430 + $i]]]), 'uji.xlsx', $jenis);
            $this->assertSame(1, $import->successful_rows, $jenis);
        }
        $this->assertSame(433.0, $this->nilai('Apotek', 2026));
    }

    public function test_file_csv_dan_file_rusak_ditolak(): void
    {
        $this->assertStringContainsString('File CSV tidak diterima lagi',
            $this->tolak(UploadedFile::fake()->createWithContent('data.csv', "indikator,puskesmas,tahun,nilai\n")));
        $this->assertStringContainsString('File Excel tidak bisa diproses',
            $this->tolak(UploadedFile::fake()->createWithContent('rusak.xlsx', 'bukan file excel')->mimeType('application/zip')));
        $this->assertSame(0, Import::count());
    }

    // ===================================================== Spreadsheet asli Tableau Dinkes

    /** Semua spreadsheet Tableau yang dipakai menghasilkan angka yang sama persis dengan data awal SIPROKES. */
    public function test_konversi_semua_spreadsheet_tableau_sama_dengan_data_awal(): void
    {
        $puskesmas = \App\Models\Puskesmas::pluck('nama')->all();
        $hasil = [];
        $dipakai = 0;
        foreach (glob(base_path('contoh-excel/tableau/*/*.xlsx')) as $f) {
            if (! \App\Support\KonversiTableau::kenali(basename($f))) {
                $this->assertNotNull(\App\Support\KonversiTableau::alasanTidakDipakai(basename($f)), basename($f) . ' harus dikenali atau diberi alasan');

                continue;
            }
            $dipakai++;
            foreach (\App\Support\KonversiTableau::konversi(basename($f), \App\Support\BacaXlsx::baca($f)[0], $puskesmas)['baris'] as [$i, $p, $t, $v]) {
                $hasil["{$i}|{$p}|{$t}"] = ($hasil["{$i}|{$p}|{$t}"] ?? 0) + $v;
            }
        }
        $this->assertSame(50, $dipakai);

        $beda = [];
        DataKesehatan::with('indikator', 'puskesmas')->get()->each(function ($d) use ($hasil, &$beda) {
            $kunci = "{$d->indikator->nama}|{$d->puskesmas?->nama}|{$d->tahun}";
            if (! array_key_exists($kunci, $hasil) || abs($hasil[$kunci] - $d->nilai) > 0.011) {
                $beda[] = $kunci . ' db=' . $d->nilai . ' konversi=' . ($hasil[$kunci] ?? 'tidak ada');
            }
        });
        $this->assertSame([], array_slice($beda, 0, 10), count($beda) . ' baris berbeda');
        $this->assertSame(12687, DataKesehatan::count());
    }

    public function test_impor_spreadsheet_tableau_kelahiran(): void
    {
        DataKesehatan::where('tahun', 2025)->whereHas('indikator', fn ($q) => $q->whereIn('nama', ['Lahir Hidup', 'Lahir Mati']))->delete();
        // Nama file di tes dibuat pendek (lihat impor()); nama asli yang panjang diuji di test_nama_file_panjang_tetap_dikenali
        $import = $this->impor($this->tableau('JUMLAH KELAHIRAN BAYI'), 'JUMLAH KELAHIRAN BAYI.xlsx');

        $this->assertSame(0, $import->getFailedRowsCount());
        $this->assertSame(17531.0, (float) DataKesehatan::where('tahun', 2025)->whereHas('indikator', fn ($q) => $q->where('nama', 'Lahir Hidup'))->sum('nilai'));
        $this->assertSame(1326.0, $this->nilai('Lahir Hidup', 2025, 'Kedungmundu')); // laki-laki + perempuan dijumlahkan
    }

    public function test_impor_spreadsheet_tableau_dengan_perbaikan_data(): void
    {
        // Kusta: kecamatan tertulis "Smg Tengah", kolom huruf besar semua; Tahun SDM berupa tanggal Excel
        DataKesehatan::query()->delete();
        $this->impor($this->tableau('KASUS BARU KUSTA'), 'KASUS BARU KUSTA.xlsx');
        $this->impor($this->tableau('Akses Sanitasi'), 'Akses Sanitasi.xlsx'); // tanpa kolom Tahun: blok 2024 lalu 2025
        $this->impor($this->tableau('P2 (1)'), 'P2 (1).xlsx');                  // anggaran, tahun berupa tanggal Excel

        $this->assertGreaterThan(0, DataKesehatan::whereHas('indikator', fn ($q) => $q->where('nama', 'like', 'Kasus Baru Kusta%'))->count());
        $this->assertSame([2024, 2025], DataKesehatan::whereHas('indikator', fn ($q) => $q->where('nama', 'KK dengan Akses Fasilitas Sanitasi'))
            ->distinct()->orderBy('tahun')->pluck('tahun')->all());
        $this->assertSame(748145956361.0, $this->nilai('Belanja Operasi', 2023)); // Belanja Operasi 2023 yang dulu tidak terhitung
    }

    public function test_spreadsheet_tableau_yang_tidak_dipakai_atau_tidak_dikenal_ditolak(): void
    {
        $this->assertStringContainsString('data rumah sakit (BOR, BTO, TOI, ALOS) belum dimuat',
            $this->tolak(UploadedFile::fake()->createWithContent('BOR BTO TOI ALOS.xlsx', file_get_contents($this->tableau('BOR BTO')))->mimeType('application/zip')));
        $this->assertStringContainsString('tidak dikenali',
            $this->tolak(UploadedFile::fake()->createWithContent('data-saya.xlsx', file_get_contents($this->tableau('BOR BTO')))->mimeType('application/zip')));
    }

    /** Nama spreadsheet Tableau bisa sampai 170 karakter; upload sungguhan tetap tersimpan dan dikenali. */
    public function test_nama_file_panjang_tetap_dikenali(): void
    {
        // File contoh disimpan dengan nama pendek (supaya tidak kena batas panjang path Windows);
        // nama aslinya dari Tableau ada di contoh-excel/tableau/daftar-nama-asli.csv
        $f = $this->tableau('PESERTA KB AKTIF');
        $asli = collect(array_map('str_getcsv', file(base_path('contoh-excel/tableau/daftar-nama-asli.csv'))))
            ->firstWhere(1, basename($f))[2];
        $this->assertGreaterThan(150, mb_strlen($asli));

        // Lewat penyimpan upload aplikasi (dipakai browser), bukan penyimpan khusus tes Livewire
        \Illuminate\Support\Facades\Storage::fake(\Livewire\Features\SupportFileUploads\FileUploadConfiguration::disk());
        $path = app(\Livewire\Features\SupportFileUploads\FileUploadController::class)
            ->validateAndStore([UploadedFile::fake()->createWithContent($asli, file_get_contents($f))], \Livewire\Features\SupportFileUploads\FileUploadConfiguration::disk())[0];
        $file = \Livewire\Features\SupportFileUploads\TemporaryUploadedFile::createFromLivewire($path);

        $this->assertLessThan(130, strlen($file->getFilename()));
        $this->assertSame($asli, \App\Filament\Actions\ImportExcelAction::namaAsli($file));
        $tabel = stream_get_contents(\App\Filament\Actions\ImportExcelAction::keTabel($file));
        $this->assertStringContainsString('KB Aktif Suntik', $tabel);
    }

    public function test_template_excel_dapat_diunduh_dan_dibaca(): void
    {
        $sheet = \App\Support\BacaXlsx::baca(\App\Filament\Actions\ImportExcelAction::buatTemplate())[0];
        $this->assertSame(['indikator', 'puskesmas', 'tahun', 'nilai'], $sheet[0]);
        $this->assertSame(['Lahir Hidup', 'Kedungmundu', 2025, 1326], $sheet[1]);
    }

    public function test_file_xls_lama_ditolak_dengan_pesan_jelas(): void
    {
        $this->actingAs(User::where('email', 'admin@siprokes.test')->first());
        Livewire::test(ManageDataKesehatans::class)
            ->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('lama.xls', "indikator,puskesmas,tahun,nilai\n")->mimeType('application/zip')])
            ->assertHasActionErrors(['file']);
        $this->assertSame(0, Import::count());
    }
}
