<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Models\Puskesmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_dashboard_publik_tampil_untuk_semua_menu(): void
    {
        foreach (array_keys(Indikator::MENU) as $menu) {
            $this->get('/?menu=' . $menu . '&tahun=2025')
                ->assertOk()
                ->assertSee('Profil Kesehatan Kota Semarang 2025');
        }
    }

    public function test_total_lahir_hidup_sesuai_jumlah_data_puskesmas(): void
    {
        $total = DataKesehatan::where('tahun', 2025)
            ->whereHas('indikator', fn ($q) => $q->where('nama', 'Lahir Hidup'))
            ->sum('nilai');

        $this->assertSame(17531.0, (float) $total); // sama dengan dashboard Tableau Dinkes

        $this->get('/?menu=kesehatan_anak&tahun=2025')
            ->assertSee('17.531');
    }

    public function test_menu_tidak_dikenal_kembali_ke_menu_pertama(): void
    {
        $this->get('/?menu=ngawur')->assertOk()->assertSee('Wilayah dan Penduduk');
    }

    public function test_data_sesuai_spreadsheet_dinkes(): void
    {
        $nilai = fn (string $indikator, int $tahun, ?string $puskesmas = null) => (float) DataKesehatan::where('tahun', $tahun)
            ->whereHas('indikator', fn ($q) => $q->where('nama', $indikator))
            ->when($puskesmas, fn ($q) => $q->whereHas('puskesmas', fn ($p) => $p->where('nama', $puskesmas)))
            ->sum('nilai');

        // Angka-angka ini sama dengan dashboard Tableau Profil Kesehatan Kota Semarang
        $this->assertSame(48.0, $nilai('Bayi Berat Badan Lahir Rendah (BBLR)', 2025, 'Tlogosari Kulon'));
        $this->assertSame(985.0, $nilai('Bayi Baru Lahir Mendapat IMD', 2025, 'Bangetayu'));
        $this->assertSame(420.0, $nilai('Apotek', 2025));
        $this->assertSame(3483198.0, $nilai('Kunjungan Rawat Jalan', 2025));
        $this->assertSame(338391.0, $nilai('Kunjungan Rawat Inap', 2025));
        // Hasil perbaikan titik ribuan: sama dengan file "total usia lanjut"
        $this->assertSame(190557.0, $nilai('Penduduk Usia Lanjut (60+ Tahun)', 2025));
    }

    public function test_dashboard_tetap_tampil_tanpa_data(): void
    {
        DataKesehatan::query()->delete();

        $this->get('/')->assertOk();
    }

    public function test_seeder_mengisi_semua_puskesmas_untuk_setiap_indikator_per_puskesmas(): void
    {
        $indikator = Indikator::where('nama', 'Lahir Hidup')->first();

        $this->assertSame(39, Puskesmas::count());
        $this->assertSame(
            Puskesmas::count(),
            DataKesehatan::where('indikator_id', $indikator->id)->where('tahun', 2025)->count(),
        );
    }
}
