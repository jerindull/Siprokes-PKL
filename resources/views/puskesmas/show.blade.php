@extends('layouts.publik')

@php
    use App\Models\Indikator;
    use App\Support\Angka;
    use App\Support\IkonMenu;

    $nilaiTeks = fn ($n, $satuan) => $n === null ? '–' : ($satuan === 'rupiah' ? 'Rp' . Angka::singkat($n) : Angka::bulat($n));
@endphp

@section('judul', 'Puskesmas ' . $puskesmas->nama . ' ' . $tahun)

@section('header-kanan')
    <select class="pilih" aria-label="Pilih puskesmas" onchange="location.href = this.value">
        @foreach($semuaPuskesmas as $p)
            <option value="{{ route('puskesmas.show', ['puskesmas' => $p->id, 'tahun' => $tahun]) }}" @selected($p->id === $puskesmas->id)>{{ $p->nama }}</option>
        @endforeach
    </select>
    <form method="GET" class="header-kanan">
        @if(request('mode') === 'expo')<input type="hidden" name="mode" value="expo">@endif
        <label for="tahun">Tahun</label>
        <select id="tahun" name="tahun" class="pilih" onchange="this.form.submit()">
            @foreach($daftarTahun as $t)
                <option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>
            @endforeach
        </select>
    </form>
@endsection

@section('header-judul')
    <a href="{{ route('puskesmas.index', ['tahun' => $tahun]) }}" class="kembali sembunyi-expo">← Semua puskesmas</a>
    <h1 class="judul">Puskesmas {{ $puskesmas->nama }}</h1>
    <p class="sub-judul">Kecamatan {{ $puskesmas->kecamatan }} · Profil Kesehatan {{ $tahun }}, dibandingkan dengan {{ $tahunLalu }}</p>
    @if(\Illuminate\Support\Facades\Route::has('peta'))
        <a href="{{ route('peta', ['tahun' => $tahun, 'kecamatan' => $puskesmas->kecamatan]) }}#detail" class="kembali sembunyi-expo">Lihat Kecamatan {{ $puskesmas->kecamatan }} di peta →</a>
    @endif
@endsection

@section('isi')
    {{-- Lompat ke menu --}}
    <nav class="tab">
        @foreach($perMenu as $menu => $kelompok)
            <a href="#{{ $menu }}" data-tema="{{ $menu }}">{!! IkonMenu::svg($menu) !!} {{ Indikator::MENU[$menu] }}</a>
        @endforeach
        @if($perMenu->count() % 5 !== 0)
            {{-- Pengisi kotak kosong di baris terakhir --}}
            <a href="{{ route('dashboard', ['tahun' => $tahun]) }}" class="tab-tambahan sembunyi-expo" style="grid-column: span {{ 5 - $perMenu->count() % 5 }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12l9-8 9 8M5 10v10h14V10"/></svg>
                Dashboard Kota →
            </a>
        @endif
    </nav>

    {{-- Ringkasan --}}
    <section class="bagian">
        <div class="kisi-kpi kisi-ringkas">
            <div class="kartu">
                <p class="kpi-nama">Indikator dengan data {{ $tahun }}</p>
                <p class="kpi-nilai angka">{{ $ringkasan['indikator'] }}</p>
                <p class="kpi-satuan">indikator per puskesmas</p>
            </div>
            <div class="kartu">
                <p class="kpi-nama">Naik dari {{ $tahunLalu }}</p>
                <p class="kpi-nilai angka">▲ {{ $ringkasan['naik'] }}</p>
                <p class="kpi-satuan">indikator</p>
            </div>
            <div class="kartu">
                <p class="kpi-nama">Turun dari {{ $tahunLalu }}</p>
                <p class="kpi-nilai angka">▼ {{ $ringkasan['turun'] }}</p>
                <p class="kpi-satuan">indikator</p>
            </div>
            <div class="kartu">
                <p class="kpi-nama">Tidak berubah</p>
                <p class="kpi-nilai angka">= {{ $ringkasan['tetap'] }}</p>
                <p class="kpi-satuan">indikator</p>
            </div>
        </div>
    </section>

    @if($tertinggi->isNotEmpty() || $terendah->isNotEmpty())
        <section class="bagian kisi-sorotan">
            <div class="kartu">
                <h2 class="sorotan-judul">Tertinggi dari {{ $jumlahPuskesmas }} puskesmas</h2>
                <p class="ket">Indikator yang nilainya paling tinggi se-Kota Semarang tahun {{ $tahun }}</p>
                @forelse($tertinggi->take(10) as $b)
                    <a href="#ind-{{ $b['id'] }}" class="cip cip-tinggi">{{ $b['nama'] }} <b class="angka">{{ $nilaiTeks($b['ini'], $b['satuan']) }}</b></a>
                @empty
                    <p class="ket">Tidak ada.</p>
                @endforelse
                @if($tertinggi->count() > 10)
                    <details class="cip-lainnya">
                        <summary>Lihat {{ $tertinggi->count() - 10 }} indikator lainnya</summary>
                        @foreach($tertinggi->slice(10) as $b)
                            <a href="#ind-{{ $b['id'] }}" class="cip cip-tinggi">{{ $b['nama'] }} <b class="angka">{{ $nilaiTeks($b['ini'], $b['satuan']) }}</b></a>
                        @endforeach
                    </details>
                @endif
            </div>
            <div class="kartu">
                <h2 class="sorotan-judul">Terendah dari {{ $jumlahPuskesmas }} puskesmas</h2>
                <p class="ket">Indikator yang nilainya paling rendah se-Kota Semarang tahun {{ $tahun }}</p>
                @forelse($terendah->take(10) as $b)
                    <a href="#ind-{{ $b['id'] }}" class="cip cip-rendah">{{ $b['nama'] }} <b class="angka">{{ $nilaiTeks($b['ini'], $b['satuan']) }}</b></a>
                @empty
                    <p class="ket">Tidak ada.</p>
                @endforelse
                @if($terendah->count() > 10)
                    <details class="cip-lainnya">
                        <summary>Lihat {{ $terendah->count() - 10 }} indikator lainnya</summary>
                        @foreach($terendah->slice(10) as $b)
                            <a href="#ind-{{ $b['id'] }}" class="cip cip-rendah">{{ $b['nama'] }} <b class="angka">{{ $nilaiTeks($b['ini'], $b['satuan']) }}</b></a>
                        @endforeach
                    </details>
                @endif
            </div>
            <p class="ket sorotan-catatan">Tinggi atau rendah belum tentu baik atau buruk: untuk jumlah kasus penyakit, nilai rendah justru lebih baik. Perbedaan juga dipengaruhi jumlah penduduk di wilayah puskesmas.</p>
        </section>
    @endif

    {{-- Rincian per menu --}}
    @foreach($perMenu as $menu => $kelompok)
        <section class="bagian" id="{{ $menu }}" data-tema="{{ $menu }}">
            <div class="bagian-kepala judul-menu">
                <h2>{!! IkonMenu::svg($menu) !!} {{ Indikator::MENU[$menu] }}</h2>
                <a href="{{ route('dashboard', ['menu' => $menu, 'tahun' => $tahun]) }}" class="ket sembunyi-expo">Lihat data kota →</a>
            </div>
            @foreach($kelompok as $namaKelompok => $baris)
                <div class="kartu kartu-profil">
                    <h3>{{ $namaKelompok }}</h3>
                    <div class="tabel-wadah">
                        <table class="tabel-profil">
                            <colgroup><col class="k-ind"><col class="k-angka"><col class="k-angka"><col class="k-ubah"><col class="k-posisi"></colgroup>
                            <thead>
                                <tr>
                                    <th>Indikator</th>
                                    <th class="kanan">{{ $tahunLalu }}</th>
                                    <th class="kanan">{{ $tahun }}</th>
                                    <th>Perubahan</th>
                                    <th>Dibanding puskesmas lain</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($baris as $b)
                                    <tr id="ind-{{ $b['id'] }}">
                                        <td class="tebal">{{ $b['nama'] }} <span class="redup">({{ $b['satuan'] }})</span></td>
                                        <td class="kanan angka redup">{{ $nilaiTeks($b['lalu'], $b['satuan']) }}</td>
                                        <td class="kanan angka tebal">{{ $nilaiTeks($b['ini'], $b['satuan']) }}</td>
                                        <td>{!! Angka::ubahHtml($b['ini'], $b['lalu'], $tahun, $tahunLalu) !!}</td>
                                        <td class="kolom-posisi">
                                            @if($b['ini'] !== null && $b['maks'] > 0)
                                                <div class="posisi" title="Rata-rata {{ $b['jumlah'] }} puskesmas: {{ $nilaiTeks($b['rata'], $b['satuan']) }}">
                                                    <div class="posisi-isi" style="width: {{ round($b['ini'] / $b['maks'] * 100, 1) }}%"></div>
                                                    <div class="posisi-rata" style="left: {{ round($b['rata'] / $b['maks'] * 100, 1) }}%"></div>
                                                </div>
                                                <span class="ket">urutan {{ $b['peringkat'] }} dari {{ $b['jumlah'] }} · rata-rata {{ $nilaiTeks($b['rata'], $b['satuan']) }}</span>
                                            @elseif($b['ini'] !== null)
                                                <span class="ket">semua puskesmas bernilai 0</span>
                                            @else
                                                <span class="ket">–</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </section>
    @endforeach

    <p class="ket keterangan-posisi">
        <span class="posisi posisi-contoh"><span class="posisi-isi" style="width:60%"></span><span class="posisi-rata" style="left:40%"></span></span>
        Batang berwarna = nilai puskesmas ini dibanding puskesmas dengan nilai tertinggi · garis gelap = rata-rata semua puskesmas
    </p>
@endsection
