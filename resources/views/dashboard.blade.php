@php
    use App\Models\Indikator;
    use App\Support\Angka;

    // Ikon menu (Heroicons outline)
    $ikonMenu = [
        'gambaran_umum' => 'M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z',
        'pengendalian_penyakit' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'kesehatan_lingkungan' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
        'sdm_kesehatan' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0M12 12.75h.008v.008H12v-.008Z',
        'kesehatan_ibu' => 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
        'usia_produktif_lanjut' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'kesehatan_anak' => 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z',
        'sarana_kesehatan' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21',
        'pembiayaan_kesehatan' => 'M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    ];

    // Teks perubahan dibanding tahun lalu, misalnya "▲ 3,2% dari 2024"
    $ubah = function (?float $ini, ?float $lalu) use ($tahun, $tahunLalu) {
        if ($ini === null) {
            return '<span class="ubah kosong">belum ada data ' . $tahun . '</span>';
        }
        $p = Angka::perubahan($ini, $lalu);
        if ($p === null) {
            return '<span class="ubah kosong">belum ada data ' . $tahunLalu . '</span>';
        }
        $panah = $p > 0.05 ? '▲' : ($p < -0.05 ? '▼' : '=');

        return '<span class="ubah">' . $panah . ' ' . str_replace('.', ',', number_format(abs($p), 1)) . '% dari ' . $tahunLalu . '</span>';
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIPROKES · Profil Kesehatan Kota Semarang {{ $tahun }}</title>
    {{-- Font dari Google (opsional). Kalau offline, otomatis memakai font bawaan sistem. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/siprokes.css') }}?v=3">
</head>
<body>

<header class="header">
    <div class="wadah">
        <div class="header-atas">
            <a href="{{ route('dashboard') }}" class="logo">
                <span class="logo-ikon">+</span>
                <span>
                    <span class="logo-nama">SIPROKES</span>
                    <span class="logo-sub">Sistem Informasi Profil Kesehatan Kota Semarang</span>
                </span>
            </a>
            <div class="header-kanan">
                <form method="GET" class="header-kanan">
                    <input type="hidden" name="menu" value="{{ $menu }}">
                    <label for="tahun">Tahun</label>
                    <select id="tahun" name="tahun" class="pilih" onchange="this.form.submit()">
                        @forelse($daftarTahun as $t)
                            <option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>
                        @empty
                            <option>{{ $tahun }}</option>
                        @endforelse
                    </select>
                    <noscript><button class="tombol-terang">Tampilkan</button></noscript>
                </form>
                <a href="{{ url('/admin') }}" class="tombol-terang">Masuk Admin</a>
            </div>
        </div>
        <h1 class="judul">Profil Kesehatan Kota Semarang {{ $tahun }}</h1>
        <p class="sub-judul">
            Dibandingkan dengan tahun {{ $tahunLalu }}
            @if($diperbarui)
                · Data terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($diperbarui)->locale('id')->translatedFormat('d F Y') }}
            @endif
        </p>
    </div>
</header>

<main class="wadah utama">

    <nav class="tab">
        @foreach(Indikator::MENU as $kode => $label)
            <a href="{{ route('dashboard', ['menu' => $kode, 'tahun' => $tahun]) }}" class="{{ $menu === $kode ? 'aktif' : '' }}">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikonMenu[$kode] }}"/></svg>
                {{ $label }}
            </a>
        @endforeach
    </nav>
    {{-- Di ponsel tab bisa digeser; geser otomatis supaya menu yang aktif terlihat --}}
    <script>
        (function () {
            var tab = document.querySelector('.tab'), aktif = tab && tab.querySelector('.aktif');
            if (aktif && tab.scrollWidth > tab.clientWidth) {
                tab.scrollLeft = aktif.offsetLeft - (tab.clientWidth - aktif.offsetWidth) / 2;
            }
        })();
    </script>

    @if(config('app.data_contoh'))
        <div class="catatan">
            <strong>Data contoh.</strong> Angka pada dashboard ini adalah data dummy untuk demonstrasi, bukan data resmi Dinas Kesehatan Kota Semarang.
        </div>
    @endif

    @if($kelompok->isEmpty())
        <div class="kartu kosong-besar">Belum ada indikator untuk menu ini.</div>
    @endif

    {{-- ===== Satu bagian untuk setiap sub menu ===== --}}
    @foreach($kelompok as $g)
        <section class="bagian">
            <div class="bagian-kepala">
                <h2>{{ $g['nama'] }}</h2>
                <span class="ket">{{ $g['tingkat'] === 'kota' ? 'Tingkat kota' : 'Jumlah dari seluruh puskesmas' }}</span>
            </div>

            @if($g['total'])
                {{-- Kelompok yang angkanya bisa dijumlah: kartu total + grafik --}}
                @php
                    $barisGrafik = $g['kartu']->map(fn ($c) => ['label' => $c['nama'], 'ini' => $c['nilai'], 'lalu' => $c['lalu']]);
                @endphp
                <div class="kisi-total">
                    <div class="kartu">
                        <p class="total-label">Total {{ $g['nama'] }}</p>
                        <p class="total-nilai angka">{{ $g['total']['nilai'] === null ? '–' : Angka::dengan($g['total']['nilai'], $g['satuan']) }}</p>
                        <p class="kpi-satuan">{{ $g['satuan'] === 'rupiah' ? 'rupiah' : $g['satuan'] }}</p>
                        {!! $ubah($g['total']['nilai'], $g['total']['lalu']) !!}
                        <ul class="rincian">
                            @foreach($g['kartu'] as $c)
                                <li>
                                    <span>{{ $c['nama'] }}</span>
                                    <span class="angka">{{ $c['nilai'] === null ? '–' : ($g['satuan'] === 'rupiah' ? 'Rp' . Angka::singkat($c['nilai']) : Angka::bulat($c['nilai'])) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="kartu">
                        @if($g['total']['nilai'] === null)
                            <p class="grafik-judul">{{ $g['nama'] }}</p>
                            <p class="ket">Data tahun {{ $tahun }} belum tersedia.</p>
                        @elseif($g['satuan'] === 'rupiah')
                            <p class="grafik-judul">Proporsi {{ $g['nama'] }} {{ $tahun }}</p>
                            @include('partials.grafik-donat', ['baris' => $barisGrafik, 'judul' => $g['nama']])
                        @else
                            <p class="grafik-judul">{{ $g['nama'] }} {{ $tahunLalu }} dan {{ $tahun }}</p>
                            @include('partials.grafik-batang', ['baris' => $barisGrafik, 'satuan' => $g['satuan']])
                        @endif
                    </div>
                </div>
            @else
                {{-- Kelompok lain: satu kartu per indikator --}}
                <div class="kisi-kpi">
                    @foreach($g['kartu'] as $c)
                        <div class="kartu">
                            <p class="kpi-nama">{{ $c['nama'] }}</p>
                            <p class="kpi-nilai angka">{{ $c['nilai'] === null ? '–' : Angka::dengan($c['nilai'], $c['satuan']) }}</p>
                            <p class="kpi-satuan">{{ $c['satuan'] }}</p>
                            {!! $ubah($c['nilai'], $c['lalu']) !!}
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    {{-- ===== Rincian per puskesmas (hanya untuk indikator per puskesmas) ===== --}}
    @if($perPuskesmas)
        @php
            $ind = $perPuskesmas['indikator'];
            $baris = $perPuskesmas['baris'];
        @endphp
        <section class="bagian kartu">
            <div class="puskesmas-kepala">
                <div>
                    <h2>{{ $ind->nama }} menurut Puskesmas</h2>
                    <p>Diurutkan dari nilai tertinggi tahun {{ $tahun }} · satuan: {{ $ind->satuan }}</p>
                </div>
                <form method="GET">
                    <input type="hidden" name="menu" value="{{ $menu }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <label for="indikator">Indikator</label>
                    <select id="indikator" name="indikator" class="pilih" onchange="this.form.submit()">
                        @foreach($indikatorPuskesmas as $i)
                            <option value="{{ $i->id }}" @selected($i->id === $ind->id)>{{ $i->nama }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @include('partials.grafik-batang', [
                'baris' => $baris->map(fn ($b) => ['label' => $b['puskesmas'], 'ini' => $b['ini'], 'lalu' => $b['lalu']]),
                'satuan' => $ind->satuan,
            ])

            <details>
                <summary>Lihat dalam bentuk tabel</summary>
                <div class="tabel-wadah">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th><th>Puskesmas</th><th>Kecamatan</th>
                                <th class="kanan">{{ $tahunLalu }}</th><th class="kanan">{{ $tahun }}</th><th class="kanan">Perubahan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($baris as $n => $b)
                                <tr>
                                    <td class="redup">{{ $n + 1 }}</td>
                                    <td class="tebal">{{ $b['puskesmas'] }}</td>
                                    <td class="redup">{{ $b['kecamatan'] }}</td>
                                    <td class="kanan angka">{{ $b['lalu'] === null ? '–' : Angka::bulat($b['lalu']) }}</td>
                                    <td class="kanan angka tebal">{{ $b['ini'] === null ? '–' : Angka::bulat($b['ini']) }}</td>
                                    <td class="kanan">{!! $ubah($b['ini'], $b['lalu']) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
    @endif
</main>

<footer class="footer">
    Sumber data: Profil Kesehatan Dinas Kesehatan Kota Semarang {{ $daftarTahun ? min($daftarTahun) . '–' . max($daftarTahun) : '' }} (diolah)<br>
    SIPROKES · Dibuat dengan Laravel &amp; Filament
</footer>
</body>
</html>
