<?php

namespace Tests\Feature;

use App\Filament\Imports\DataKesehatanImporter;
use App\Models\DataKesehatan;
use App\Models\User;
use Database\Seeders\IndikatorSeeder;
use Database\Seeders\PuskesmasSeeder;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ImportDataTest extends TestCase
{
    use RefreshDatabase;

    private DataKesehatanImporter $importer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PuskesmasSeeder::class, IndikatorSeeder::class]);
        DataKesehatan::query()->delete(); // mulai dari tabel data yang kosong

        $import = Import::create([
            'user_id' => User::factory()->create()->id,
            'file_name' => 'uji.csv',
            'file_path' => 'uji.csv',
            'importer' => DataKesehatanImporter::class,
            'total_rows' => 1,
        ]);

        $kolom = ['indikator' => 'indikator', 'puskesmas' => 'puskesmas', 'tahun' => 'tahun', 'nilai' => 'nilai'];
        $this->importer = new DataKesehatanImporter($import, $kolom, []);
    }

    private function impor(string $indikator, string $puskesmas, string $tahun, string $nilai): void
    {
        ($this->importer)(compact('indikator', 'puskesmas', 'tahun', 'nilai'));
    }

    public function test_baris_valid_tersimpan(): void
    {
        $this->impor('Lahir Hidup', 'Kedungmundu', '2025', '1950');

        $this->assertDatabaseHas('data_kesehatans', ['tahun' => 2025, 'nilai' => 1950]);
    }

    public function test_upload_ulang_memperbarui_bukan_menggandakan(): void
    {
        $this->impor('Lahir Hidup', 'Kedungmundu', '2025', '1950');
        $this->impor('Lahir Hidup', 'Kedungmundu', '2025', '2000');

        $this->assertSame(1, DataKesehatan::count());
        $this->assertSame(2000.0, DataKesehatan::first()->nilai);
    }

    public function test_format_angka_indonesia_dibaca_benar(): void
    {
        $this->impor('Lahir Hidup', 'Mijen', '2025', '1.119');

        $this->assertSame(1119.0, DataKesehatan::first()->nilai);
    }

    public function test_indikator_tingkat_kota_tanpa_puskesmas(): void
    {
        $this->impor('Apotek', '', '2025', '420');

        $this->assertDatabaseHas('data_kesehatans', ['puskesmas_id' => null, 'nilai' => 420]);
    }

    public function test_indikator_salah_ketik_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->impor('Lahir Hidupp', 'Mijen', '2025', '10');
    }

    public function test_nilai_negatif_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->impor('Lahir Hidup', 'Mijen', '2025', '-5');
    }

    public function test_indikator_per_puskesmas_wajib_isi_puskesmas(): void
    {
        $this->expectException(ValidationException::class);
        $this->impor('Lahir Hidup', '', '2025', '500');
    }

    public function test_indikator_kota_tidak_boleh_isi_puskesmas(): void
    {
        $this->expectException(ValidationException::class);
        $this->impor('Apotek', 'Mijen', '2025', '10');
    }
}
