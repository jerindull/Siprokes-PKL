<?php

namespace Tests\Feature;

use App\Models\Puskesmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CariPuskesmasTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_halaman_cari_puskesmas_menampilkan_semua_puskesmas(): void
    {
        $this->get('/cari-puskesmas')
            ->assertOk()
            ->assertSee('Cari Puskesmas')
            ->assertSee('Puskesmas terdekat dari lokasi saya')
            ->assertSee('39 puskesmas');
    }

    public function test_semua_puskesmas_punya_koordinat_di_wilayah_semarang(): void
    {
        $this->assertSame(39, Puskesmas::count());

        foreach (Puskesmas::all() as $p) {
            $this->assertTrue($p->punyaLokasi(), "{$p->nama} belum punya koordinat");
            $this->assertTrue($p->latitude > -7.2 && $p->latitude < -6.9, "{$p->nama}: latitude di luar Semarang");
            $this->assertTrue($p->longitude > 110.2 && $p->longitude < 110.6, "{$p->nama}: longitude di luar Semarang");
        }
    }

    public function test_pencarian_nama_dan_kecamatan(): void
    {
        $this->get('/cari-puskesmas?q=tembalang')
            ->assertOk()
            ->assertSee('Puskesmas Bulusan')
            ->assertSee('Puskesmas Kedungmundu')
            ->assertSee('Puskesmas Rowosari')
            ->assertDontSee('Puskesmas Mangkang');

        $this->get('/cari-puskesmas?q=xyz-tidak-ada')
            ->assertOk()
            ->assertSee('Tidak ada puskesmas yang cocok');
    }

    public function test_filter_24_jam_hanya_menampilkan_puskesmas_24_jam(): void
    {
        $this->get('/cari-puskesmas?24jam=1')
            ->assertOk()
            ->assertSee('Puskesmas Halmahera')   // rawat inap, 24 jam
            ->assertDontSee('Puskesmas Miroto'); // bukan rawat inap
    }

    public function test_label_buka_24_jam_mengikuti_daftar_dinkes(): void
    {
        // 10 puskesmas rawat inap yang diumumkan Dinkes Kota Semarang tetap buka 24 jam
        $daftar = ['Bangetayu', 'Gunungpati', 'Halmahera', 'Karangdoro', 'Karangmalang', 'Mangkang', 'Ngaliyan', 'Ngesrep', 'Srondol', 'Tlogosari Kulon'];
        $this->assertSame($daftar, Puskesmas::where('layanan_24_jam', true)->orderBy('nama')->pluck('nama')->all());

        $this->get('/cari-puskesmas')
            ->assertSee('Buka 24 jam')
            ->assertSee('Hanya yang buka 24 jam')
            ->assertDontSee('Gawat darurat 24 jam');
    }

    public function test_filter_24_jam_disembunyikan_kalau_belum_ada_data(): void
    {
        Puskesmas::query()->update(['layanan_24_jam' => false]);

        $this->get('/cari-puskesmas')
            ->assertOk()
            ->assertDontSee('Hanya yang buka 24 jam')
            ->assertDontSee('Buka 24 jam');
    }

    public function test_pilihan_kecamatan_tersedia_sebagai_cadangan_gps(): void
    {
        // Setiap kecamatan puskesmas punya titik tengah, dan titik itu berada di Kota Semarang
        foreach (Puskesmas::pluck('kecamatan')->unique() as $kec) {
            $this->assertArrayHasKey($kec, Puskesmas::PUSAT_KECAMATAN, "titik tengah Kec. {$kec} belum ada");
        }
        $this->assertCount(16, Puskesmas::PUSAT_KECAMATAN);

        $halaman = $this->get('/cari-puskesmas')->assertOk()->assertSee('atau pilih kecamatan Anda');
        foreach (Puskesmas::PUSAT_KECAMATAN as $kec => [$lat, $lng]) {
            $this->assertTrue($lat > -7.2 && $lat < -6.9 && $lng > 110.2 && $lng < 110.6, "{$kec} di luar Semarang");
            $halaman->assertSee('<option value="' . $kec . '" data-lat="' . $lat . '" data-lng="' . $lng . '">', escape: false);
        }
    }

    public function test_semua_puskesmas_punya_nomor_telepon(): void
    {
        $this->assertSame([], Puskesmas::whereNull('telepon')->pluck('nama')->all());
    }

    public function test_tombol_rute_mengarah_ke_google_maps_dengan_koordinat(): void
    {
        $p = Puskesmas::where('nama', 'Ngesrep')->first();

        $this->assertStringStartsWith('https://www.google.com/maps/dir/?api=1&destination=', $p->urlRute());
        $this->assertStringContainsString(urlencode($p->latitude . ',' . $p->longitude), $p->urlRute());

        $this->get('/cari-puskesmas?q=ngesrep')->assertSee($p->urlRute(), escape: true);
    }

    public function test_tombol_telepon_hanya_muncul_jika_ada_nomor(): void
    {
        $p = Puskesmas::where('nama', 'Ngesrep')->first();
        $this->assertSame('tel:0247474113', $p->telUri());

        $p->update(['telepon' => null]);
        $this->assertNull($p->fresh()->telUri());
    }

    public function test_dashboard_punya_tautan_ke_cari_puskesmas(): void
    {
        $this->get('/')->assertOk()->assertSee(route('cari-puskesmas'));
        $this->get('/puskesmas')->assertOk()->assertSee(route('cari-puskesmas'));
    }

    public function test_profil_puskesmas_tetap_di_alamat_puskesmas(): void
    {
        $p = Puskesmas::where('nama', 'Ngesrep')->first();

        $this->get('/puskesmas')->assertOk()->assertSee('Profil Puskesmas');
        $this->get('/puskesmas/' . $p->id)->assertOk()->assertSee('Ngesrep');
        $this->get('/cari-puskesmas?q=ngesrep')->assertSee(route('puskesmas.show', ['puskesmas' => $p->id]));
    }
}
