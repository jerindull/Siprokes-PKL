{{--
    Cari Puskesmas: pencarian nama/kecamatan/jalan, puskesmas terdekat dari lokasi pengguna,
    tombol rute Google Maps, telepon, dan filter buka 24 jam. Kalau GPS tidak bisa dipakai (misalnya dibuka dari HP
    lewat http://IP-laptop), pengunjung memilih kecamatannya sebagai titik awal. Memakai kerangka layouts.publik.
--}}
@extends('layouts.publik')

@section('judul', 'Cari Puskesmas')

@section('header-kanan')
    <a href="{{ route('dashboard') }}" class="tombol-terang">← Dashboard</a>
    <a href="{{ route('puskesmas.index') }}" class="tombol-terang">Profil Puskesmas</a>
@endsection

@section('header-judul')
    <h1 class="judul">Cari Puskesmas</h1>
    <p class="sub-judul">{{ $jumlahSemua }} puskesmas di Kota Semarang · cari berdasarkan nama atau temukan yang terdekat, lalu buka rutenya di Google Maps</p>
@endsection

@section('isi')
    {{-- ===== Panel pencarian ===== --}}
    <section class="kartu cari-panel">
        <form method="GET" action="{{ route('cari-puskesmas') }}" class="cari-form" id="form-cari">
            <label for="q" class="sr-only">Cari puskesmas</label>
            <div class="cari-input">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Ketik nama puskesmas, kecamatan, atau jalan…" autocomplete="off">
            </div>
            @if($jumlah24Jam > 0)
                <label class="cek">
                    <input type="checkbox" name="24jam" value="1" id="filter-24" @checked($hanya24Jam)>
                    Hanya yang buka 24 jam <span class="redup">({{ $jumlah24Jam }})</span>
                </label>
            @endif
            <noscript><button class="tombol tombol-utama">Cari</button></noscript>
        </form>

        <div class="lokasi-baris">
            <button type="button" class="tombol tombol-utama" id="tombol-lokasi" hidden>
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                Puskesmas terdekat dari lokasi saya
            </button>
            <label class="pilih-kec">
                <span id="label-kec">atau pilih kecamatan Anda</span>
                <select id="pilih-kec" aria-labelledby="label-kec">
                    <option value="">— Kecamatan —</option>
                    @foreach($pusatKecamatan as $namaKec => [$latKec, $lngKec])
                        <option value="{{ $namaKec }}" data-lat="{{ $latKec }}" data-lng="{{ $lngKec }}">{{ $namaKec }}</option>
                    @endforeach
                </select>
            </label>
            <p class="lokasi-status" id="lokasi-status" role="status" aria-live="polite"></p>
        </div>
    </section>

    {{-- ===== Hasil ===== --}}
    <section class="bagian">
        <div class="bagian-kepala">
            <h2 id="judul-hasil">{{ $q !== '' ? 'Hasil pencarian "' . $q . '"' : 'Semua puskesmas' }}</h2>
            <span class="ket" id="jumlah-hasil">{{ $puskesmas->count() }} puskesmas</span>
        </div>

        <div class="kisi-cari" id="daftar">
            @foreach($puskesmas as $p)
                <article class="kartu pkm"
                         data-cari="{{ \Illuminate\Support\Str::lower($p->nama . ' ' . $p->kecamatan . ' ' . $p->alamat) }}"
                         data-24="{{ $p->layanan_24_jam ? 1 : 0 }}"
                         @if($p->punyaLokasi()) data-lat="{{ $p->latitude }}" data-lng="{{ $p->longitude }}" @endif>
                    <div class="pkm-kepala">
                        <div>
                            <h3>Puskesmas {{ $p->nama }}</h3>
                            <p class="pkm-kec">Kec. {{ $p->kecamatan }}</p>
                        </div>
                        <span class="pkm-jarak angka" hidden></span>
                    </div>

                    @if($p->layanan_24_jam || $p->rawat_inap)
                        <div class="lencana-baris">
                            @if($p->layanan_24_jam)<span class="lencana lencana-merah">Buka 24 jam</span>@endif
                            @if($p->rawat_inap)<span class="lencana">Rawat inap</span>@endif
                        </div>
                    @endif

                    <p class="pkm-alamat">{{ $p->alamat ?: 'Alamat belum tersedia' }}</p>
                    @if($p->telepon)
                        <p class="pkm-telp angka">{{ $p->telepon }}</p>
                    @endif

                    <div class="pkm-aksi">
                        <a href="{{ $p->urlRute() }}" target="_blank" rel="noopener" class="tombol tombol-utama aksi-rute">
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z"/></svg>
                            Rute
                        </a>
                        @if($p->telUri())
                            <a href="{{ $p->telUri() }}" class="tombol tombol-garis">
                                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                                Telepon
                            </a>
                        @endif
                        <a href="{{ $p->urlPeta() }}" target="_blank" rel="noopener" class="tombol tombol-garis">Lihat peta</a>
                        <a href="{{ route('puskesmas.show', ['puskesmas' => $p->id]) }}" class="tombol tombol-garis">Profil</a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="kartu kosong-besar" id="kosong" @if($puskesmas->isNotEmpty()) hidden @endif>
            Tidak ada puskesmas yang cocok. Coba kata kunci lain, misalnya nama kecamatan.
        </div>

        <p class="ket catatan-jarak">
            Jarak dihitung lurus dari lokasi Anda, atau dari titik tengah kecamatan yang dipilih (bukan jarak tempuh).
            Rute dan perkiraan waktu perjalanan dibuka di Google Maps, yang memakai lokasi HP Anda sendiri.
            Status buka 24 jam mengikuti pengumuman Dinas Kesehatan Kota Semarang untuk puskesmas rawat inap; sebaiknya telepon dulu sebelum datang.
            Data lokasi dan telepon: Dinas Kesehatan Kota Semarang, PPID Kota Semarang, Google Maps &amp; OpenStreetMap (diolah).
        </p>
    </section>

<script>
(function () {
    var daftar = document.getElementById('daftar');
    var kartu = Array.prototype.slice.call(daftar.querySelectorAll('.pkm'));
    var inputCari = document.getElementById('q');
    var filter24 = document.getElementById('filter-24');
    var tombolLokasi = document.getElementById('tombol-lokasi');
    var pilihKec = document.getElementById('pilih-kec');
    var status = document.getElementById('lokasi-status');
    var judul = document.getElementById('judul-hasil');
    var jumlah = document.getElementById('jumlah-hasil');
    var kosong = document.getElementById('kosong');
    var lokasiSaya = null;

    // Dengan JavaScript aktif, pencarian langsung menyaring tanpa memuat ulang halaman.
    document.getElementById('form-cari').addEventListener('submit', function (e) { e.preventDefault(); terapkan(); });
    inputCari.addEventListener('input', terapkan);
    if (filter24) filter24.addEventListener('change', terapkan);

    // Simpan tautan rute asli, supaya titik awal bisa diganti / dilepas lagi.
    kartu.forEach(function (k) { var r = k.querySelector('.aksi-rute'); r.dataset.asli = r.href; });

    // Jarak garis lurus antara dua titik di bumi (rumus haversine), dalam km.
    function jarakKm(lat1, lng1, lat2, lng2) {
        var R = 6371, rad = Math.PI / 180;
        var dLat = (lat2 - lat1) * rad, dLng = (lng2 - lng1) * rad;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function formatJarak(km) {
        return km < 1 ? Math.round(km * 1000) + ' m' : km.toFixed(1).replace('.', ',') + ' km';
    }

    function terapkan() {
        var kata = inputCari.value.trim().toLowerCase();
        var hanya24 = filter24 ? filter24.checked : false;
        var tampil = 0;

        kartu.forEach(function (k) {
            var cocok = (!kata || k.dataset.cari.indexOf(kata) !== -1) && (!hanya24 || k.dataset['24'] === '1');
            k.hidden = !cocok;
            if (cocok) tampil++;
        });

        // Kalau lokasi pengguna sudah diketahui, urutkan dari yang terdekat.
        if (lokasiSaya) {
            kartu.slice().sort(function (a, b) {
                return (parseFloat(a.dataset.km) || 1e9) - (parseFloat(b.dataset.km) || 1e9);
            }).forEach(function (k) { daftar.appendChild(k); });
            var pertama = kartu.filter(function (k) { return !k.hidden && k.dataset.km; })
                .sort(function (a, b) { return a.dataset.km - b.dataset.km; })[0];
            kartu.forEach(function (k) { k.classList.toggle('terdekat', k === pertama); });
        }

        judul.textContent = lokasiSaya
            ? (kata ? 'Hasil "' + inputCari.value.trim() + '", dari yang terdekat' : 'Puskesmas terdekat dari ' + lokasiSaya.nama)
            : (kata ? 'Hasil pencarian "' + inputCari.value.trim() + '"' : 'Semua puskesmas');
        jumlah.textContent = tampil + ' puskesmas';
        kosong.hidden = tampil > 0;

        // Simpan kata kunci di alamat halaman, supaya bisa dibagikan / dimuat ulang.
        var url = new URL(window.location.href);
        kata ? url.searchParams.set('q', inputCari.value.trim()) : url.searchParams.delete('q');
        hanya24 ? url.searchParams.set('24jam', '1') : url.searchParams.delete('24jam');
        history.replaceState(null, '', url);
    }

    // dariGps = true: titik dari GPS perangkat. false: titik tengah kecamatan pilihan pengunjung.
    function pakaiLokasi(lat, lng, akurasi, dariGps, namaKec) {
        lokasiSaya = { lat: lat, lng: lng, nama: dariGps ? 'lokasi Anda' : 'Kec. ' + namaKec };
        kartu.forEach(function (k) {
            var label = k.querySelector('.pkm-jarak');
            var rute = k.querySelector('.aksi-rute');
            if (k.dataset.lat) {
                var km = jarakKm(lat, lng, parseFloat(k.dataset.lat), parseFloat(k.dataset.lng));
                k.dataset.km = km;
                label.textContent = formatJarak(km);
                label.hidden = false;
                // Dari GPS: rute dimulai dari titik pengguna. Dari kecamatan: titik awal dibiarkan kosong,
                // supaya Google Maps memakai lokasi HP sendiri (titik tengah kecamatan hanya perkiraan).
                var u = new URL(rute.dataset.asli);
                if (dariGps) u.searchParams.set('origin', lat + ',' + lng);
                rute.href = u.toString();
            }
        });
        status.textContent = dariGps
            ? 'Lokasi ditemukan' + (akurasi ? ' (ketepatan ±' + Math.round(akurasi) + ' m)' : '') + '. Daftar diurutkan dari yang terdekat.'
            : 'Diurutkan dari titik tengah Kec. ' + namaKec + ' (perkiraan). Puskesmas di kecamatan sebelah bisa saja lebih dekat.';
        if (dariGps) pilihKec.value = '';
        status.className = 'lokasi-status berhasil';
        tombolLokasi.disabled = false;
        terapkan();
        var pertama = daftar.querySelector('.pkm.terdekat');
        if (pertama) pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // Kalau GPS gagal, arahkan ke pilihan kecamatan sebagai jalan keluar.
    function gagal(pesan) {
        status.textContent = pesan + ' Sementara itu, pilih kecamatan Anda di kolom kecamatan.';
        status.className = 'lokasi-status gagal';
        tombolLokasi.disabled = false;
        pilihKec.focus();
    }

    pilihKec.addEventListener('change', function () {
        var o = pilihKec.options[pilihKec.selectedIndex];
        if (!o.value) return;
        pakaiLokasi(parseFloat(o.dataset.lat), parseFloat(o.dataset.lng), null, false, o.value);
    });

    // Tombol lokasi hanya muncul kalau browser mendukung geolokasi.
    if ('geolocation' in navigator) {
        tombolLokasi.hidden = false;
        tombolLokasi.addEventListener('click', function () {
            // Browser hanya mengizinkan lokasi di https:// atau localhost.
            if (!window.isSecureContext) {
                gagal('Lokasi GPS tidak bisa diambil karena halaman ini tidak dibuka lewat https:// atau localhost.');
                return;
            }
            tombolLokasi.disabled = true;
            status.textContent = 'Mencari lokasi Anda…';
            status.className = 'lokasi-status';
            navigator.geolocation.getCurrentPosition(
                function (pos) { pakaiLokasi(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy, true); },
                function (err) {
                    if (err.code === err.PERMISSION_DENIED) {
                        gagal('Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser.');
                    } else if (err.code === err.TIMEOUT) {
                        gagal('Lokasi terlalu lama ditemukan. Pastikan GPS / lokasi perangkat aktif.');
                    } else {
                        gagal('Lokasi tidak bisa ditemukan. Pastikan GPS / lokasi perangkat aktif.');
                    }
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
            );
        });
    }
})();
</script>
@endsection
