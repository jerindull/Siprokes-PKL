{{--
    Kerangka halaman publik SIPROKES (dashboard dan profil puskesmas).
    Bagian yang diisi tiap halaman: judul, header-kanan, header-judul, isi.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') · SIPROKES</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
    {{-- Font dari Google (opsional). Kalau offline, otomatis memakai font bawaan sistem. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/siprokes.css') }}?v=9">
</head>
<body class="{{ request('mode') === 'expo' ? 'mode-expo' : '' }}" data-tema="@yield('tema', 'gambaran_umum')">

<header class="header">
    <div class="wadah">
        <div class="header-atas">
            <a href="{{ route('dashboard') }}" class="logo">
                <img src="{{ asset('img/logo-siprokes.svg') }}" alt="" class="logo-ikon" width="44" height="44">
                <span>
                    <span class="logo-nama">SIPROKES</span>
                    <span class="logo-sub">Sistem Informasi Profil Kesehatan Kota Semarang</span>
                </span>
            </a>
            <div class="header-kanan">
                @yield('header-kanan')
                <a href="{{ url('/admin') }}" class="tombol-terang sembunyi-expo">Masuk Admin</a>
            </div>
        </div>
        @yield('header-judul')
    </div>
</header>

<main class="wadah utama">
    @yield('isi')
</main>

<footer class="footer">
    Sumber data: Profil Kesehatan Dinas Kesehatan Kota Semarang {{ $daftarTahun ? min($daftarTahun) . '–' . max($daftarTahun) : '' }} (diolah)<br>
    SIPROKES · Dibuat dengan Laravel &amp; Filament
    <span class="sembunyi-expo"> · <a href="{{ route('dashboard', ['mode' => 'expo']) }}" class="tautan-expo">Mode Expo</a></span>
</footer>

@if(request('mode') === 'expo')
    @include('partials.mode-expo')
@endif
</body>
</html>
