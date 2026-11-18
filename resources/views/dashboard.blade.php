@extends('layouts.publik')

@php
    use App\Models\Indikator;
    use App\Support\Angka;
    use App\Support\IkonMenu;
@endphp

@section('judul', 'Profil Kesehatan Kota Semarang ' . $tahun)
@section('tema', $menu)

@section('header-kanan')
    <form method="GET" class="header-kanan">
        <input type="hidden" name="menu" value="{{ $menu }}">
        @if(request('mode') === 'expo')<input type="hidden" name="mode" value="expo">@endif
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
@if(\Illuminate\Support\Facades\Route::has('peta'))
        <a href="{{ route('peta', ['tahun' => $tahun]) }}" class="tombol-terang sembunyi-expo">Peta Kecamatan</a>
    @endif
    <a href="{{ route('puskesmas.index', ['tahun' => $tahun]) }}" class="tombol-terang sembunyi-expo">Profil Puskesmas</a>
    <a href="{{ route('cari-puskesmas') }}" class="tombol-terang sembunyi-expo">Cari Puskesmas</a>
@endsection

@section('header-judul')
    <h1 class="judul">Profil Kesehatan Kota Semarang {{ $tahun }}</h1>
    <p class="sub-judul">
        Dibandingkan dengan tahun {{ $tahunLalu }}
        @if($diperbarui)
            · Data terakhir diperbarui {{ \Illuminate\Support\Carbon::parse($diperbarui)->locale('id')->translatedFormat('d F Y') }}
        @endif
    </p>
@endsection

@section('isi')
    <nav class="tab">
        @foreach(Indikator::MENU as $kode => $label)
            <a href="{{ route('dashboard', ['menu' => $kode, 'tahun' => $tahun]) }}" class="{{ $menu === $kode ? 'aktif' : '' }}" data-tema="{{ $kode }}">
                {!! IkonMenu::svg($kode) !!}
                {{ $label }}
            </a>
        @endforeach
        {{-- Kotak ke-10 supaya baris kedua penuh (9 menu dalam 5 kolom) --}}
        <a href="{{ route('puskesmas.index', ['tahun' => $tahun]) }}" class="tab-tambahan sembunyi-expo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M10 9h4M12 7v4"/></svg>
            Profil Puskesmas →
        </a>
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
                        {!! Angka::ubahHtml($g['total']['nilai'], $g['total']['lalu'], $tahun, $tahunLalu) !!}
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
                            {!! Angka::ubahHtml($c['nilai'], $c['lalu'], $tahun, $tahunLalu) !!}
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
                                    <td class="tebal"><a class="tautan" href="{{ route('puskesmas.show', ['puskesmas' => $b['id'], 'tahun' => $tahun]) }}">{{ $b['puskesmas'] }}</a></td>
                                    <td class="redup">{{ $b['kecamatan'] }}</td>
                                    <td class="kanan angka">{{ $b['lalu'] === null ? '–' : Angka::bulat($b['lalu']) }}</td>
                                    <td class="kanan angka tebal">{{ $b['ini'] === null ? '–' : Angka::bulat($b['ini']) }}</td>
                                    <td class="kanan">{!! Angka::ubahHtml($b['ini'], $b['lalu'], $tahun, $tahunLalu) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
    @endif
@endsection
