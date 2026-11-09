@php
    use App\Models\Indikator;
    use App\Support\PemeriksaanData;

    $jumlahTinggi = $semua->where('tingkat', 'tinggi')->count();
    $perJenis = $semua->countBy('jenis');
@endphp

<x-filament-panels::page>
    <style>
        .pd-kisi { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); }
        .pd-angka { font-size: 28px; font-weight: 700; line-height: 1.1; }
        .pd-ket { font-size: 13px; opacity: .7; }
        .pd-filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
        .pd-filter label { display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px; }
        .pd-tabel { width: 100%; border-collapse: collapse; font-size: 14px; }
        .pd-tabel th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; opacity: .65; padding: 10px 12px; border-bottom: 1px solid rgba(128,128,128,.25); }
        .pd-tabel td { padding: 12px; border-bottom: 1px solid rgba(128,128,128,.15); vertical-align: top; }
        .pd-tabel td.pd-ind { font-weight: 600; max-width: 340px; }
        .pd-tabel .pd-menu { font-size: 12px; opacity: .65; font-weight: 400; margin-top: 2px; }
        .pd-wadah { overflow-x: auto; }
        .pd-tabel td:first-child { min-width: 130px; white-space: nowrap; }
        .pd-tabel td:first-child .fi-badge { max-width: none; }
        .pd-tabel td:first-child .truncate { overflow: visible; text-overflow: clip; }
        .pd-kosong { text-align: center; padding: 32px; opacity: .7; }
        .pd-tautan { color: rgb(var(--primary-600)); font-weight: 600; white-space: nowrap; }
        .pd-tautan:hover { text-decoration: underline; }
    </style>

    <p class="pd-ket" style="margin-top:-8px">
        Sistem memeriksa data setiap tahun secara otomatis dan menandai pola yang tidak wajar, misalnya data yang semuanya 0,
        data yang sama persis dengan tahun lalu, perubahan yang terlalu besar, atau dua indikator yang isinya sama.
        Temuan bukan berarti datanya pasti salah, tetapi perlu dikonfirmasi ke pengelola data sebelum dipublikasikan.
    </p>

    <div class="pd-kisi">
        <x-filament::section>
            <div class="pd-ket">Total temuan {{ $tahun }}</div>
            <div class="pd-angka">{{ $semua->count() }}</div>
        </x-filament::section>
        <x-filament::section>
            <div class="pd-ket">Segera dicek</div>
            <div class="pd-angka" style="color: rgb(var(--danger-600))">{{ $jumlahTinggi }}</div>
        </x-filament::section>
        @foreach(PemeriksaanData::JENIS as $kode => $label)
            <x-filament::section>
                <div class="pd-ket">{{ $label }}</div>
                <div class="pd-angka">{{ $perJenis[$kode] ?? 0 }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section>
        <div class="pd-filter">
            <div>
                <label for="pd-tahun">Tahun</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="pd-tahun" wire:model.live="tahun">
                        @foreach($daftarTahun as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="pd-jenis">Jenis temuan</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="pd-jenis" wire:model.live="jenis">
                        <option value="">Semua jenis</option>
                        @foreach(PemeriksaanData::JENIS as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div>
                <label for="pd-menu">Menu</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="pd-menu" wire:model.live="menu">
                        <option value="">Semua menu</option>
                        @foreach(Indikator::MENU as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div class="pd-ket" style="margin-left:auto">Menampilkan {{ $temuan->count() }} dari {{ $semua->count() }} temuan</div>
        </div>

        <div class="pd-wadah" style="margin-top:16px">
            @if($temuan->isEmpty())
                <div class="pd-kosong">Tidak ada temuan. Data tahun {{ $tahun }} tidak menunjukkan pola yang tidak wajar.</div>
            @else
                <table class="pd-tabel">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Indikator</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($temuan as $t)
                            <tr>
                                <td>
                                    <x-filament::badge :color="$t['tingkat'] === 'tinggi' ? 'danger' : 'warning'">
                                        {{ PemeriksaanData::TINGKAT[$t['tingkat']] }}
                                    </x-filament::badge>
                                </td>
                                <td class="pd-ind">
                                    {{ $t['indikator'] }}
                                    <div class="pd-menu">{{ Indikator::MENU[$t['menu']] ?? $t['menu'] }} · {{ $t['kelompok'] }}</div>
                                </td>
                                <td style="white-space:nowrap">{{ PemeriksaanData::JENIS[$t['jenis']] }}</td>
                                <td>{{ $t['keterangan'] }}</td>
                                <td><a class="pd-tautan" href="{{ $tautanData($t) }}">Lihat data →</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
