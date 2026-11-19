<?php

namespace Tests\Feature\BlackBox;

use App\Filament\Pages\PemeriksaanKualitasData;
use App\Filament\Resources\DataKesehatanResource\Pages\ManageDataKesehatans;
use App\Filament\Resources\IndikatorResource\Pages\ManageIndikators;
use App\Filament\Resources\PuskesmasResource\Pages\ManagePuskesmas;
use App\Filament\Widgets\DataPerTahunChart;
use App\Filament\Widgets\RingkasanData;
use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use App\Models\User;
use App\Support\PemeriksaanData;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Imports\Models\FailedImportRow;
use Filament\Actions\Imports\Models\Import;
use Filament\Pages\Auth\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Skenario Black Box Testing SIPROKES (Bab IV laporan capstone).
 * Nama setiap tes diawali kode skenario, misalnya uj01 = UJ-01.
 * Jalankan: php artisan test --filter=BlackBoxTest
 */
class BlackBoxTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        $user = User::where('email', 'admin@siprokes.test')->first();
        $this->actingAs($user);

        return $user;
    }

    private function nilai(string $indikator, int $tahun, ?string $puskesmas = null): float
    {
        return (float) DataKesehatan::where('tahun', $tahun)
            ->whereHas('indikator', fn ($q) => $q->where('nama', $indikator))
            ->when($puskesmas, fn ($q) => $q->whereHas('puskesmas', fn ($p) => $p->where('nama', $puskesmas)))
            ->sum('nilai');
    }

    /**
     * Membuat file Excel (.xlsx) dari teks tabel (kolom dipisah koma atau titik koma, tiap sel disimpan sebagai teks
     * seperti yang diketik admin), lalu mengunggahnya lewat tombol Import Excel yang sebenarnya.
     */
    private function impor(string $tabel): Import
    {
        $path = tempnam(sys_get_temp_dir(), 'uji') . '.xlsx';
        $writer = new \OpenSpout\Writer\XLSX\Writer;
        $writer->openToFile($path);
        $pemisah = str_contains(strtok($tabel, "\n"), ';') ? ';' : ',';
        foreach (preg_split('/\R/', trim($tabel)) as $baris) {
            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(str_getcsv($baris, $pemisah, '"', '')));
        }
        $writer->close();

        return $this->imporFile($path, 'uji.xlsx');
    }

    /** Mengunggah file lewat tombol Import Excel, lalu mengembalikan catatan impornya. */
    private function imporFile(string $path, string $namaFile): Import
    {
        $this->admin();
        $uji = Livewire::test(ManageDataKesehatans::class)
            ->mountAction('import')
            // Jenis file dibuat pendek: di mode tes Livewire menulis jenis file ke nama file sementara, dan jenis .xlsx
            // yang panjang membuat path di Windows melebihi ±260 karakter. Jenis file tidak dipakai untuk validasi.
            ->set('mountedActionsData.0.file', UploadedFile::fake()->createWithContent($namaFile, file_get_contents($path))->mimeType('application/zip'));
        // Pesan penolakan asli ditampilkan kalau file ditolak (bukan hanya "Berkas wajib diisi")
        $this->assertSame([], $uji->errors()->all(), 'File ditolak: ' . implode(' | ', $uji->errors()->all()));
        $uji->callMountedAction()->assertHasNoActionErrors();

        return Import::latest('id')->first();
    }

    private function alasanGagal(Import $import): string
    {
        return FailedImportRow::where('import_id', $import->id)->pluck('validation_error')->implode(' | ');
    }

    // ===================================================== Dashboard publik

    public function test_uj01_dashboard_dibuka_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Profil Kesehatan Kota Semarang 2025')->assertSee('Kesehatan Anak');
    }

    public function test_uj02_memilih_menu(): void
    {
        $this->get('/?menu=kesehatan_ibu')->assertOk()->assertSee('Sasaran Ibu')->assertSee('Jumlah Ibu Hamil');
        $this->get('/?menu=pembiayaan_kesehatan')->assertOk()->assertSee('Kepesertaan JKN');
    }

    public function test_uj03_menu_tidak_dikenal(): void
    {
        $this->get('/?menu=tidak-ada')->assertOk()->assertSee('Wilayah dan Penduduk');
    }

    public function test_uj04_memilih_tahun(): void
    {
        $this->get('/?tahun=2024')->assertOk()->assertSee('Profil Kesehatan Kota Semarang 2024')->assertSee('Dibandingkan dengan tahun 2023');
    }

    public function test_uj05_kartu_angka_dan_perubahan(): void
    {
        // Lahir hidup 2025 = 17.531, 2024 = 17.401 -> naik 0,7%
        $this->get('/?menu=kesehatan_anak&tahun=2025')->assertSee('17.531')->assertSee('▲ 0,7% dari 2024', false);
    }

    public function test_uj06_tanpa_data_pembanding(): void
    {
        // Data BBLR baru tersedia mulai 2024, sehingga tahun 2024 tidak punya pembanding 2023
        $this->get('/?menu=kesehatan_anak&tahun=2024')->assertSee('belum ada data 2023');
    }

    public function test_uj07_kartu_total_kelompok(): void
    {
        // Kepesertaan JKN 2025 = 399.365 + 244.671 + 723.345 + 277.111 + 62.323 = 1.706.815 -> "1,71 juta"
        $this->get('/?menu=pembiayaan_kesehatan&tahun=2025')->assertSee('Total Kepesertaan JKN')->assertSee('1,71 juta');
    }

    public function test_uj08_grafik_donat_anggaran(): void
    {
        $this->get('/?menu=pembiayaan_kesehatan&tahun=2025')->assertSee('Proporsi Alokasi Anggaran menurut Sumber 2025')
            ->assertSee('conic-gradient', false)->assertSee('80,2%');
    }

    public function test_uj09_grafik_per_puskesmas_dengan_pilihan_indikator(): void
    {
        $bblr = Indikator::where('nama', 'Bayi Berat Badan Lahir Rendah (BBLR)')->first();
        $html = $this->get('/?menu=kesehatan_anak&tahun=2025&indikator=' . $bblr->id)->assertOk()
            ->assertSee('Bayi Berat Badan Lahir Rendah (BBLR) menurut Puskesmas')->getContent();
        // Diurutkan dari nilai tertinggi: Tlogosari Kulon (48) muncul paling atas pada grafik
        $grafik = substr($html, strpos($html, 'menurut Puskesmas'));
        $this->assertSame(1, preg_match('/batang-label">([^<]+)</', $grafik, $m));
        $this->assertSame('Tlogosari Kulon', $m[1]);
    }

    public function test_uj10_tabel_rincian_per_puskesmas(): void
    {
        $html = $this->get('/?menu=kesehatan_anak&tahun=2025')->getContent();
        $this->assertStringContainsString('Lihat dalam bentuk tabel', $html);
        $tabel = substr($html, strpos($html, '<tbody>'), strpos($html, '</tbody>') - strpos($html, '<tbody>'));
        $this->assertSame(39, substr_count($tabel, '<tr>'));
    }

    public function test_uj11_sumber_dan_tanggal_data(): void
    {
        $this->get('/')->assertSee('Sumber data: Profil Kesehatan Dinas Kesehatan Kota Semarang 2023–2025')->assertSee('Data terakhir diperbarui');
    }

    public function test_uj12_data_tahun_belum_tersedia(): void
    {
        // Penyebab kematian ibu 2025 sengaja tidak dimuat (lihat laporan konversi)
        $this->get('/?menu=kesehatan_ibu&tahun=2025')->assertSee('Data tahun 2025 belum tersedia.');
    }

    public function test_uj13_dashboard_tanpa_data(): void
    {
        DataKesehatan::query()->delete();
        $this->get('/')->assertOk();
    }

    // ===================================================== Autentikasi

    public function test_uj14_login_valid(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['email' => 'admin@siprokes.test', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_uj15_login_password_salah(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['email' => 'admin@siprokes.test', 'password' => 'salah123'])
            ->call('authenticate')
            ->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_uj16_akses_admin_tanpa_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/data-kesehatans')->assertRedirect('/admin/login');
    }

    public function test_uj17_logout(): void
    {
        $this->admin();
        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    // ===================================================== Dashboard admin

    public function test_uj18_widget_ringkasan(): void
    {
        $this->admin();
        Livewire::test(RingkasanData::class)->assertSee('97,5%')->assertSee('4.983 dari 5.111 data terisi')->assertSee('17.531')->assertSee('39');
    }

    public function test_uj19_grafik_kelengkapan_per_menu(): void
    {
        $this->admin();
        Livewire::test(DataPerTahunChart::class)->assertSee('Kelengkapan Data per Menu');
        $this->get('/admin')->assertOk()->assertSee('Dasbor');
    }

    // ===================================================== Data kesehatan

    public function test_uj20_pencarian_data(): void
    {
        $this->admin();
        $jumlah = DataKesehatan::whereHas('indikator', fn ($q) => $q->where('nama', 'like', '%Posbindu%'))->count();
        Livewire::test(ManageDataKesehatans::class)->searchTable('Posbindu')->assertCountTableRecords($jumlah);
    }

    public function test_uj21_filter_tahun_dan_menu(): void
    {
        $this->admin();
        Livewire::test(ManageDataKesehatans::class)
            ->filterTable('tahun', 2023)->assertCountTableRecords(DataKesehatan::where('tahun', 2023)->count());
        Livewire::test(ManageDataKesehatans::class)
            ->filterTable('menu', 'pembiayaan_kesehatan')
            ->assertCountTableRecords(DataKesehatan::whereHas('indikator', fn ($q) => $q->where('menu', 'pembiayaan_kesehatan'))->count());
    }

    public function test_uj22_tambah_data_valid(): void
    {
        $this->admin();
        $ind = Indikator::where('nama', 'Lahir Hidup')->first();
        $p = Puskesmas::where('nama', 'Mijen')->first();
        Livewire::test(ManageDataKesehatans::class)
            ->callAction('create', data: ['indikator_id' => $ind->id, 'puskesmas_id' => $p->id, 'tahun' => 2026, 'nilai' => 900])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('data_kesehatans', ['indikator_id' => $ind->id, 'puskesmas_id' => $p->id, 'tahun' => 2026, 'nilai' => 900]);
    }

    public function test_uj23_tambah_data_tanpa_nilai(): void
    {
        $this->admin();
        $ind = Indikator::where('nama', 'Lahir Hidup')->first();
        Livewire::test(ManageDataKesehatans::class)
            ->callAction('create', data: ['indikator_id' => $ind->id, 'puskesmas_id' => Puskesmas::first()->id, 'tahun' => 2026, 'nilai' => null])
            ->assertHasActionErrors(['nilai' => 'required']);
    }

    public function test_uj24_tambah_data_ganda(): void
    {
        $this->admin();
        $ind = Indikator::where('nama', 'Lahir Hidup')->first();
        $p = Puskesmas::where('nama', 'Mijen')->first();
        Livewire::test(ManageDataKesehatans::class)
            ->callAction('create', data: ['indikator_id' => $ind->id, 'puskesmas_id' => $p->id, 'tahun' => 2025, 'nilai' => 1])
            ->assertHasActionErrors(['tahun' => 'unique']);
    }

    public function test_uj25_tambah_data_tingkat_kota_tanpa_puskesmas(): void
    {
        $this->admin();
        $ind = Indikator::where('nama', 'Apotek')->first();
        Livewire::test(ManageDataKesehatans::class)
            ->callAction('create', data: ['indikator_id' => $ind->id, 'tahun' => 2026, 'nilai' => 425])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('data_kesehatans', ['indikator_id' => $ind->id, 'puskesmas_id' => null, 'tahun' => 2026, 'nilai' => 425]);
    }

    public function test_uj26_ubah_data(): void
    {
        $this->admin();
        $data = DataKesehatan::where('tahun', 2025)->first();
        Livewire::test(ManageDataKesehatans::class)
            ->callTableAction('edit', $data, data: ['nilai' => 12345])
            ->assertHasNoTableActionErrors();
        $this->assertSame(12345.0, $data->fresh()->nilai);
    }

    public function test_uj27_hapus_data(): void
    {
        $this->admin();
        $data = DataKesehatan::where('tahun', 2025)->first();
        Livewire::test(ManageDataKesehatans::class)->callTableAction('delete', $data);
        $this->assertModelMissing($data);
    }

    public function test_uj28_hapus_beberapa_data(): void
    {
        $this->admin();
        $data = DataKesehatan::where('tahun', 2025)->take(3)->get();
        Livewire::test(ManageDataKesehatans::class)->callTableBulkAction('delete', $data);
        foreach ($data as $d) {
            $this->assertModelMissing($d);
        }
    }

    // ===================================================== Impor data

    public function test_uj29_impor_data_satu_tahun(): void
    {
        DataKesehatan::where('tahun', 2025)->delete();
        $mulai = microtime(true);
        $import = $this->imporFile(base_path('contoh-excel/profil-kesehatan-2025.xlsx'), 'profil-kesehatan-2025.xlsx');
        $detik = microtime(true) - $mulai;

        $this->assertSame(4983, $import->total_rows);
        $this->assertSame(4983, $import->successful_rows);
        $this->assertSame(17531.0, $this->nilai('Lahir Hidup', 2025));
        $this->assertLessThan(30, $detik, 'NFR-01: impor satu tahun < 30 detik');
        fwrite(STDERR, sprintf("[UJ-29] impor 4.983 baris: %.1f detik\n", $detik));
    }

    public function test_uj30_impor_file_csv_ditolak(): void
    {
        // Sejak versi ini hanya file Excel (.xlsx) yang diterima; file CSV ditolak dengan pesan yang jelas
        $this->admin();
        $uji = Livewire::test(ManageDataKesehatans::class)
            ->mountAction('import')
            ->set('mountedActionsData.0.file', UploadedFile::fake()->createWithContent('data.csv', "indikator,puskesmas,tahun,nilai\nLahir Hidup,Mijen,2026,700\n"));
        $this->assertStringContainsString('File CSV tidak diterima lagi', implode(' | ', $uji->errors()->all()));
        $this->assertSame(0, Import::count());
    }

    public function test_uj31_impor_indikator_tidak_terdaftar(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidupp,Mijen,2026,700\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('Indikator tidak ditemukan', $this->alasanGagal($import));
    }

    public function test_uj32_impor_puskesmas_tidak_terdaftar(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,Puskesmas Tidak Ada,2026,700\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('Puskesmas tidak ditemukan', $this->alasanGagal($import));
    }

    public function test_uj33_impor_nilai_negatif(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,Mijen,2026,-5\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('Nilai minimal 0', $this->alasanGagal($import));
    }

    public function test_uj34_impor_nilai_bukan_angka(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,Mijen,2026,abc\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('Nilai harus berupa angka', $this->alasanGagal($import));
    }

    public function test_uj35_impor_tahun_di_luar_rentang(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,Mijen,1990,700\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('Tahun harus di antara 2000 dan 2100', $this->alasanGagal($import));
    }

    public function test_uj36_impor_indikator_puskesmas_tanpa_puskesmas(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,,2026,700\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('kolom puskesmas tidak boleh kosong', $this->alasanGagal($import));
    }

    public function test_uj37_impor_indikator_kota_dengan_puskesmas(): void
    {
        $import = $this->impor("indikator,puskesmas,tahun,nilai\nApotek,Mijen,2026,10\n");
        $this->assertSame(0, $import->successful_rows);
        $this->assertStringContainsString('data tingkat kota, kosongkan kolom puskesmas', $this->alasanGagal($import));
    }

    public function test_uj38_impor_format_angka_indonesia(): void
    {
        $import = $this->impor("indikator;puskesmas;tahun;nilai\nLahir Hidup;Mijen;2026;1.950\nPosyandu Aktif;Mijen;2026;\"12,5\"\n");
        $this->assertSame(2, $import->successful_rows);
        $this->assertSame(1950.0, $this->nilai('Lahir Hidup', 2026, 'Mijen'));
        $this->assertSame(12.5, $this->nilai('Posyandu Aktif', 2026, 'Mijen'));
    }

    public function test_uj39_impor_ulang_memperbarui_data(): void
    {
        $sebelum = DataKesehatan::count();
        $this->impor("indikator,puskesmas,tahun,nilai\nLahir Hidup,Mijen,2025,999\n");
        $this->assertSame($sebelum, DataKesehatan::count());
        $this->assertSame(999.0, $this->nilai('Lahir Hidup', 2025, 'Mijen'));
    }

    public function test_uj40_impor_campuran_dan_baris_gagal(): void
    {
        $import = $this->imporFile(base_path('contoh-excel/contoh-data-salah.xlsx'), 'contoh-data-salah.xlsx');
        $this->assertSame(7, $import->total_rows);
        $this->assertSame(1, $import->successful_rows);
        $this->assertSame(6, $import->getFailedRowsCount());
        // Baris gagal dapat diunduh beserta alasannya
        $this->get(route('filament.imports.failed-rows.download', ['import' => $import]))
            ->assertOk()->assertDownload();
    }

    public function test_uj41_impor_tanpa_file_dan_contoh_kolom(): void
    {
        $this->admin();
        Livewire::test(ManageDataKesehatans::class)
            ->mountAction('import')
            ->callMountedAction()   // modal tidak dikirim tanpa file
            ->assertHasActionErrors(['file' => 'required']);
        $kolom = collect(\App\Filament\Imports\DataKesehatanImporter::getColumns())
            ->map(fn ($c) => $c->getExampleHeader() . '=' . $c->getExample())->implode(',');
        $this->assertSame('indikator=Lahir Hidup,puskesmas=Kedungmundu,tahun=2025,nilai=1326', $kolom);
    }

    // ===================================================== Ekspor data

    public function test_uj42_ekspor_data_xlsx_dan_csv(): void
    {
        $this->admin();
        Livewire::test(ManageDataKesehatans::class)
            ->filterTable('tahun', 2025)
            ->callAction('export')
            ->assertHasNoActionErrors();
        $export = Export::latest('id')->first();
        $this->assertNotNull($export->completed_at);
        $this->assertSame(4983, $export->successful_rows);
        $xlsx = $this->get(route('filament.exports.download', ['export' => $export, 'format' => 'xlsx']))->assertOk()->assertDownload();
        $csv = $this->get(route('filament.exports.download', ['export' => $export, 'format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('indikator,sub_menu,satuan,puskesmas,tahun,nilai', strtok($csv, "\n"));
        $this->assertSame(4984, substr_count(trim($csv), "\n") + 1); // header + 4.983 baris

        // File Excel hasil ekspor dapat diimpor kembali tanpa diubah
        $path = tempnam(sys_get_temp_dir(), 'ekspor') . '.xlsx';
        file_put_contents($path, $xlsx->baseResponse instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            ? file_get_contents($xlsx->baseResponse->getFile()->getPathname()) : $xlsx->streamedContent());
        DataKesehatan::where('tahun', 2025)->delete();
        $import = $this->imporFile($path, 'ekspor-2025.xlsx');
        $this->assertSame(4983, $import->successful_rows);
        $this->assertSame(17531.0, $this->nilai('Lahir Hidup', 2025));
    }

    // ===================================================== Puskesmas

    public function test_uj43_tambah_puskesmas(): void
    {
        $this->admin();
        Livewire::test(ManagePuskesmas::class)
            ->callAction('create', data: ['nama' => 'Puskesmas Uji', 'kecamatan' => 'Tembalang'])
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('puskesmas', ['nama' => 'Puskesmas Uji', 'kecamatan' => 'Tembalang']);
    }

    public function test_uj44_nama_puskesmas_ganda(): void
    {
        $this->admin();
        Livewire::test(ManagePuskesmas::class)
            ->callAction('create', data: ['nama' => 'Mijen', 'kecamatan' => 'Mijen'])
            ->assertHasActionErrors(['nama' => 'unique']);
    }

    public function test_uj45_filter_kecamatan(): void
    {
        $this->admin();
        Livewire::test(ManagePuskesmas::class)->filterTable('kecamatan', 'Banyumanik')->assertCountTableRecords(4);
    }

    public function test_uj46_hapus_puskesmas(): void
    {
        $this->admin();
        $p = Puskesmas::where('nama', 'Bulusan')->first();
        Livewire::test(ManagePuskesmas::class)->callTableAction('delete', $p);
        $this->assertModelMissing($p);
        $this->assertSame(0, DataKesehatan::where('puskesmas_id', $p->id)->count());
    }

    // ===================================================== Indikator

    public function test_uj47_indikator_baru_tampil_di_dashboard(): void
    {
        $this->admin();
        Livewire::test(ManageIndikators::class)
            ->callAction('create', data: ['menu' => 'kesehatan_anak', 'sub_menu' => 'Indikator Uji', 'nama' => 'Balita Ditimbang Uji',
                'satuan' => 'balita', 'tingkat' => 'puskesmas', 'urutan' => 999])
            ->assertHasNoActionErrors();
        $this->impor("indikator,puskesmas,tahun,nilai\nBalita Ditimbang Uji,Mijen,2025,321\n");
        $this->get('/?menu=kesehatan_anak&tahun=2025')->assertSee('Indikator Uji')->assertSee('Balita Ditimbang Uji')->assertSee('321');
    }

    public function test_uj48_nama_indikator_ganda(): void
    {
        $this->admin();
        Livewire::test(ManageIndikators::class)
            ->callAction('create', data: ['menu' => 'kesehatan_anak', 'sub_menu' => 'X', 'nama' => 'Lahir Hidup', 'satuan' => 'bayi', 'tingkat' => 'puskesmas'])
            ->assertHasActionErrors(['nama' => 'unique']);
    }

    public function test_uj49_filter_indikator_per_menu(): void
    {
        $this->admin();
        Livewire::test(ManageIndikators::class)->filterTable('menu', 'pembiayaan_kesehatan')->assertCountTableRecords(13);
    }

    public function test_uj50_mengubah_urutan_indikator(): void
    {
        $this->admin();
        $a = Indikator::where('nama', 'Lahir Hidup')->first();
        $b = Indikator::where('nama', 'Lahir Mati')->first();
        Livewire::test(ManageIndikators::class)->call('toggleTableReordering')->call('reorderTable', [(string) $b->id, (string) $a->id]);
        $this->assertLessThan($a->fresh()->urutan, $b->fresh()->urutan);
    }

    // ===================================================== Migrasi data

    public function test_uj51_data_hasil_migrasi_sesuai_sumber(): void
    {
        $this->assertSame(39, Puskesmas::count());
        $this->assertSame(285, Indikator::count());
        $this->assertSame(12687, DataKesehatan::count());
        // Angka-angka ini sama dengan dashboard Tableau Dinas Kesehatan
        $this->assertSame(17531.0, $this->nilai('Lahir Hidup', 2025));
        $this->assertSame(48.0, $this->nilai('Bayi Berat Badan Lahir Rendah (BBLR)', 2025, 'Tlogosari Kulon'));
        $this->assertSame(985.0, $this->nilai('Bayi Baru Lahir Mendapat IMD', 2025, 'Bangetayu'));
        $this->assertSame(420.0, $this->nilai('Apotek', 2025));
        $this->assertSame(3483198.0, $this->nilai('Kunjungan Rawat Jalan', 2025));
        $this->assertSame(190557.0, $this->nilai('Penduduk Usia Lanjut (60+ Tahun)', 2025));
    }

    // ===================================================== Menu anggota tim (Gambaran Umum, Kesling, P2P, SDM)

    public function test_uj56_menu_gambaran_umum(): void
    {
        // Luas wilayah 2025 = jumlah 16 kecamatan = 373,6 km²; penduduk Pedurungan 2025 = 199.876 jiwa
        $this->get('/?menu=gambaran_umum&tahun=2025')->assertOk()
            ->assertSee('Wilayah dan Penduduk')->assertSee('373,6')->assertSee('km²', false)
            ->assertSee('Kecamatan Pedurungan')->assertSee('199.876');
        $this->assertSame(1702768.0, $this->nilai('Jumlah Penduduk', 2025));
    }

    public function test_uj57_menu_pengendalian_penyakit(): void
    {
        // Kasus TBC 2025 = 2.330 laki-laki + 1.808 perempuan = 4.138; kasus HIV 2025 total 612
        $this->get('/?menu=pengendalian_penyakit&tahun=2025')->assertOk()
            ->assertSee('Total Kasus Tuberkulosis (Semua Kasus)')->assertSee('4.138')
            ->assertSee('Kasus TBC Laki-Laki menurut Puskesmas');
        $hiv = DataKesehatan::where('tahun', 2025)->whereHas('indikator', fn ($q) => $q->where('nama', 'like', 'HIV %'))->sum('nilai');
        $this->assertSame(612.0, (float) $hiv);
    }

    public function test_uj58_menu_kesehatan_lingkungan(): void
    {
        // Total KK dengan akses sanitasi 2025 sama dengan baris total di spreadsheet: 571.931
        $this->get('/?menu=kesehatan_lingkungan&tahun=2025')->assertOk()
            ->assertSee('Sanitasi Total Berbasis Masyarakat (STBM)')->assertSee('571.931');
    }

    public function test_uj59_menu_sdm_kesehatan(): void
    {
        $this->get('/?menu=sdm_kesehatan&tahun=2025')->assertOk()
            ->assertSee('Total Tenaga Kesehatan di Puskesmas')->assertSee('1.879')
            ->assertSee('Tenaga Kesehatan di Rumah Sakit')->assertSee('12.545');
        $this->assertSame(321.0, $this->nilai('Dokter', 2025));
    }

    // ===================================================== Non-fungsional

    public function test_uj52_waktu_tampil_dashboard(): void
    {
        $terlama = 0;
        foreach (array_keys(Indikator::MENU) as $menu) {
            $mulai = microtime(true);
            $this->get('/?menu=' . $menu)->assertOk();
            $terlama = max($terlama, microtime(true) - $mulai);
        }
        $this->assertLessThan(3, $terlama, 'NFR-02: dashboard < 3 detik');
        fwrite(STDERR, sprintf("[UJ-52] waktu tampil dashboard terlama: %.2f detik\n", $terlama));
    }

    public function test_uj53_keamanan_password_dan_csrf(): void
    {
        $this->assertStringStartsWith('$2y$', User::first()->getAttributes()['password']);
        $this->get('/admin/login')->assertOk()->assertSee('csrf-token', false);
    }

    public function test_uj54_bahasa_indonesia(): void
    {
        $this->admin();
        $this->get('/admin/data-kesehatans')->assertOk()->assertSee('Import Excel')->assertSee('Tambah Data')->assertSee('Cari');
    }

    public function test_uj55_dashboard_tanpa_cdn(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script[^>]+src="https?:/i', $html);
        $this->assertStringNotContainsString('cdn.', $html);
    }

    // ===================================================== Profil puskesmas

    private function idPuskesmas(string $nama): int
    {
        return Puskesmas::where('nama', $nama)->value('id');
    }

    public function test_uj60_daftar_puskesmas(): void
    {
        $res = $this->get('/puskesmas')->assertOk()->assertSee('Kecamatan Tembalang')->assertSee('Puskesmas Kedungmundu');
        $this->assertSame(39, substr_count($res->getContent(), 'class="kartu kartu-puskesmas"'));
        $this->assertSame(16, substr_count($res->getContent(), 'class="bagian kelompok-kecamatan"'));
    }

    public function test_uj61_profil_puskesmas(): void
    {
        // Lahir hidup Kedungmundu 2025 = 1.326, tertinggi dari 39 puskesmas (sama dengan grafik per puskesmas di dashboard)
        $this->get('/puskesmas/' . $this->idPuskesmas('Kedungmundu') . '?tahun=2025')->assertOk()
            ->assertSee('Puskesmas Kedungmundu')->assertSee('Kecamatan Tembalang')
            ->assertSee('Lahir Hidup')->assertSee('1.326')->assertSee('urutan 1 dari 39')
            ->assertSee('Tertinggi dari 39 puskesmas')->assertSee('Kesehatan Lingkungan')->assertSee('SDM Kesehatan');
    }

    public function test_uj62_profil_puskesmas_tidak_ada(): void
    {
        $this->get('/puskesmas/99999')->assertNotFound();
    }

    public function test_uj63_tautan_dari_dashboard_ke_profil(): void
    {
        $id = $this->idPuskesmas('Tlogosari Kulon');
        $indikator = Indikator::where('nama', 'Bayi Berat Badan Lahir Rendah (BBLR)')->value('id');
        $this->get('/?menu=kesehatan_anak&tahun=2025&indikator=' . $indikator)->assertOk()
            ->assertSee(route('puskesmas.show', ['puskesmas' => $id, 'tahun' => 2025]), false)
            ->assertSee(route('puskesmas.index', ['tahun' => 2025]), false);
    }

    public function test_uj64_profil_puskesmas_tahun_lain(): void
    {
        $this->get('/puskesmas/' . $this->idPuskesmas('Kedungmundu') . '?tahun=2024')->assertOk()
            ->assertSee('Profil Kesehatan 2024, dibandingkan dengan 2023');
    }

    // ===================================================== Pemeriksaan kualitas data

    public function test_uj65_pemeriksaan_menemukan_pola_tidak_wajar(): void
    {
        $t2025 = (new PemeriksaanData)->periksa(2025);
        $t2024 = (new PemeriksaanData)->periksa(2024);
        $ada = fn ($temuan, $jenis, $kata) => $temuan->contains(fn ($t) => $t['jenis'] === $jenis && str_contains($t['indikator'], $kata));

        $this->assertTrue($ada($t2025, 'lonjakan', 'Ibu Hamil Diperiksa Hepatitis'));        // 215 menjadi 19.075
        $this->assertTrue($ada($t2025, 'semua_nol', 'Ibu Hamil K4'));                         // 18.104 menjadi 0
        $this->assertTrue($ada($t2025, 'indikator_kembar', 'Diare Semua Umur Mendapat Oralit'));
        $this->assertTrue($ada($t2024, 'sama_tahun_lalu', 'Jumlah Penduduk menurut Kecamatan'));
        $this->assertTrue($ada($t2024, 'indikator_kembar', 'KK Cuci Tangan Pakai Sabun (CTPS)'));
        $this->assertSame(30, $t2025->count());
        $this->assertSame(19, $t2024->count());
    }

    public function test_uj66_halaman_pemeriksaan_data(): void
    {
        $this->get('/admin/pemeriksaan-data')->assertRedirect('/admin/login');
        $this->admin();
        $this->get('/admin/pemeriksaan-data')->assertOk()
            ->assertSee('Pemeriksaan Kualitas Data')->assertSee('Total temuan 2025')
            ->assertSee('Ibu Hamil Diperiksa Hepatitis')->assertSee('Naik 8.772% dari 215 (2024) menjadi 19.075.');
        $this->assertSame('16', PemeriksaanKualitasData::getNavigationBadge());
    }

    public function test_uj67_filter_pemeriksaan_data(): void
    {
        $this->admin();
        Livewire::test(PemeriksaanKualitasData::class)
            ->assertSee('Menampilkan 30 dari 30 temuan')
            ->set('jenis', 'semua_nol')->assertSee('Menampilkan 12 dari 30 temuan')->assertDontSee('Ibu Hamil Diperiksa Hepatitis')
            ->set('jenis', '')->set('tahun', 2024)->assertSee('Menampilkan 19 dari 19 temuan');
    }

    public function test_uj68_temuan_hilang_setelah_data_diperbaiki(): void
    {
        $this->admin();
        $this->assertTrue(PemeriksaanKualitasData::temuan(2025)->contains('indikator', 'Ibu Hamil K4'));

        // Admin mengisi ulang data K4 2025 yang semuanya 0 (di sini memakai angka 2024 sebagai contoh perbaikan);
        // temuan untuk K4 harus hilang dan angka di menu samping berkurang satu
        $k4 = Indikator::where('nama', 'Ibu Hamil K4')->value('id');
        $angka2024 = DataKesehatan::where('indikator_id', $k4)->where('tahun', 2024)->pluck('nilai', 'puskesmas_id');
        DataKesehatan::where('indikator_id', $k4)->where('tahun', 2025)->get()
            ->each(fn ($d) => $d->update(['nilai' => $angka2024[$d->puskesmas_id] + 1]));

        $this->assertFalse(PemeriksaanKualitasData::temuan(2025)->contains('indikator', 'Ibu Hamil K4'));
        $this->assertSame('15', PemeriksaanKualitasData::getNavigationBadge());
    }

    // ===================================================== Mode expo

    public function test_uj69_mode_expo_menu_berikutnya(): void
    {
        $this->get('/?mode=expo')->assertOk()
            ->assertSee('id="expo-pil"', false)->assertSee('Berikutnya: Kesehatan Anak')
            ->assertSee('menu=kesehatan_anak', false)->assertSee('langkah=1', false);
        $this->get('/')->assertOk()->assertDontSee('id="expo-pil"', false);
    }

    public function test_uj70_mode_expo_berputar(): void
    {
        // Setelah menu terakhir (langkah 8) tampil profil puskesmas acak, lalu kembali ke menu pertama
        $this->get('/?mode=expo&menu=pembiayaan_kesehatan&langkah=8')->assertOk()
            ->assertSee('Berikutnya: Profil puskesmas pilihan acak')->assertSee('data-berikut="' . url('/puskesmas') . '/', false);
        $id = $this->idPuskesmas('Kedungmundu');
        $this->get('/puskesmas/' . $id . '?mode=expo&langkah=9')->assertOk()
            ->assertSee('href="' . url('/puskesmas/' . $id) . '" class="expo-keluar"', false) // tombol Keluar membuang mode expo
            ->assertSee('Berikutnya: Gambaran Umum')->assertSee('data-berikut="' . e(route('dashboard', ['menu' => 'gambaran_umum', 'mode' => 'expo', 'langkah' => 0])) . '"', false);
    }
}
