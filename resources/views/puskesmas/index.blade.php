@extends('layouts.publik')

@section('judul', 'Profil Puskesmas')

@section('header-kanan')
    <a href="{{ route('dashboard', ['tahun' => $tahun]) }}" class="tombol-terang">← Dashboard Kota</a>
    <a href="{{ route('cari-puskesmas') }}" class="tombol-terang">Cari Terdekat</a>
@if(\Illuminate\Support\Facades\Route::has('peta'))
        <a href="{{ route('peta', ['tahun' => $tahun]) }}" class="tombol-terang">Peta Kecamatan</a>
    @endif
@endsection

@section('header-judul')
    <h1 class="judul">Profil Puskesmas</h1>
    <p class="sub-judul">Pilih puskesmas untuk melihat semua indikatornya dari seluruh menu dalam satu halaman</p>
@endsection

@section('isi')
    <div class="kartu cari-puskesmas">
        <label for="cari">Cari puskesmas atau kecamatan</label>
        <input id="cari" type="search" class="pilih" placeholder="Contoh: Kedungmundu atau Tembalang" autocomplete="off">
    </div>

    @foreach($perKecamatan as $kecamatan => $daftar)
        <section class="bagian kelompok-kecamatan" data-kecamatan="{{ strtolower($kecamatan) }}">
            <div class="bagian-kepala">
                <h2>Kecamatan {{ $kecamatan }}</h2>
                <span class="ket">{{ $daftar->count() }} puskesmas</span>
            </div>
            <div class="kisi-puskesmas">
                @foreach($daftar as $p)
                    <a href="{{ route('puskesmas.show', ['puskesmas' => $p->id, 'tahun' => $tahun]) }}"
                       class="kartu kartu-puskesmas" data-nama="{{ strtolower($p->nama) }}">
                        <span class="kartu-puskesmas-nama">Puskesmas {{ $p->nama }}</span>
                        <span class="ket">Lihat profil →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <script>
        // Penyaring sederhana: sembunyikan puskesmas yang tidak cocok dengan kata kunci
        document.getElementById('cari').addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('.kelompok-kecamatan').forEach(function (g) {
                var cocokKec = g.dataset.kecamatan.indexOf(q) !== -1, ada = false;
                g.querySelectorAll('.kartu-puskesmas').forEach(function (k) {
                    var tampil = !q || cocokKec || k.dataset.nama.indexOf(q) !== -1;
                    k.style.display = tampil ? '' : 'none';
                    ada = ada || tampil;
                });
                g.style.display = ada ? '' : 'none';
            });
        });
    </script>
@endsection
