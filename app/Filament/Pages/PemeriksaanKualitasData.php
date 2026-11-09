<?php

namespace App\Filament\Pages;

use App\Filament\Resources\DataKesehatanResource;
use App\Models\DataKesehatan;
use App\Models\Indikator;
use App\Support\PemeriksaanData;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Halaman admin yang menampilkan hasil pemeriksaan kualitas data otomatis.
 * Temuan dihitung ulang setiap kali data berubah (kunci cache memakai waktu perubahan terakhir).
 */
class PemeriksaanKualitasData extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationLabel = 'Pemeriksaan Data';

    protected static ?string $title = 'Pemeriksaan Kualitas Data';

    protected static ?string $slug = 'pemeriksaan-data';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.pemeriksaan-data';

    public ?int $tahun = null;

    public string $jenis = '';

    public string $menu = '';

    public function mount(): void
    {
        $this->tahun = (int) request()->query('tahun', DataKesehatan::daftarTahun()[0] ?? now()->year);
    }

    public static function temuan(int $tahun): Collection
    {
        // Tanda versi data: berubah setiap kali ada data yang ditambah, diubah, atau dihapus
        $versi = json_encode([
            DataKesehatan::selectRaw('COUNT(*) as c, SUM(nilai) as s, MAX(updated_at) as u, MAX(id) as i')->first()?->toArray(),
            Indikator::selectRaw('COUNT(*) as c, MAX(updated_at) as u')->first()?->toArray(),
        ]);

        return Cache::remember('pemeriksaan-data:' . $tahun . ':' . md5($versi), now()->addDay(),
            fn () => (new PemeriksaanData)->periksa($tahun));
    }

    /** Jumlah temuan "perlu segera dicek" untuk tahun terbaru, tampil sebagai angka merah di menu samping. */
    public static function getNavigationBadge(): ?string
    {
        $tahun = DataKesehatan::daftarTahun()[0] ?? null;
        if (! $tahun) {
            return null;
        }
        $jumlah = static::temuan($tahun)->where('tingkat', 'tinggi')->count();

        return $jumlah ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Temuan yang perlu segera dicek pada tahun terbaru';
    }

    protected function getViewData(): array
    {
        $semua = static::temuan($this->tahun);
        $temuan = $semua
            ->when($this->jenis, fn ($c) => $c->where('jenis', $this->jenis))
            ->when($this->menu, fn ($c) => $c->where('menu', $this->menu))
            ->values();

        return [
            'daftarTahun' => DataKesehatan::daftarTahun(),
            'semua' => $semua,
            'temuan' => $temuan,
            'tautanData' => fn (array $t) => $t['indikator_id']
                ? DataKesehatanResource::getUrl('index', ['tableFilters' => [
                    'tahun' => ['value' => $this->tahun],
                    'indikator_id' => ['value' => $t['indikator_id']],
                ]])
                : DataKesehatanResource::getUrl('index', ['tableFilters' => ['tahun' => ['value' => $this->tahun]]]),
        ];
    }
}
