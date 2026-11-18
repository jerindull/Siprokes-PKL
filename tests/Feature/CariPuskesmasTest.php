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
