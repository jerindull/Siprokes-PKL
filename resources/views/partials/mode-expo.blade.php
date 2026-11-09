{{--
    Mode Expo: halaman bergulir sendiri pelan-pelan, lalu pindah ke menu berikutnya.
    Urutan: 9 menu dashboard, lalu profil satu puskesmas acak, lalu kembali ke menu pertama.
    Kalau pengunjung menyentuh layar, menggulir, atau menekan tombol, Mode Expo berhenti sejenak (20 detik).
    Tekan Esc atau klik "Keluar" untuk kembali ke tampilan biasa. Gunakan F11 agar layar penuh.
--}}
@php
    $menuExpo = array_keys(\App\Models\Indikator::MENU);
    $langkahExpo = collect($menuExpo)
        ->map(fn ($m) => ['nama' => \App\Models\Indikator::MENU[$m], 'url' => fn ($n) => route('dashboard', ['menu' => $m, 'mode' => 'expo', 'langkah' => $n])])
        ->push(['nama' => 'Profil puskesmas pilihan acak', 'url' => fn ($n) => route('puskesmas.show', [
            'puskesmas' => \App\Models\Puskesmas::inRandomOrder()->value('id') ?? 1, 'mode' => 'expo', 'langkah' => $n,
        ])]);
    $sekarangExpo = max(0, (int) request('langkah', 0)) % $langkahExpo->count();
    $nomorBerikut = ($sekarangExpo + 1) % $langkahExpo->count();
    $berikutExpo = $langkahExpo[$nomorBerikut];
    $keluarExpo = request()->fullUrlWithoutQuery(['mode', 'langkah']);
@endphp

<div id="expo-pil" class="expo-pil" role="status" data-berikut="{{ ($berikutExpo['url'])($nomorBerikut) }}">
    <span class="expo-titik"></span>
    <span id="expo-status">Mode Expo</span>
    <span class="expo-berikut">· Berikutnya: {{ $berikutExpo['nama'] }}</span>
    <a href="{{ $keluarExpo }}" class="expo-keluar">Keluar</a>
    <span class="expo-progres"><span id="expo-progres-isi"></span></span>
</div>

<script>
    (function () {
        var BERIKUT = document.getElementById('expo-pil').dataset.berikut;
        var KELUAR = @json($keluarExpo);
        var KECEPATAN_MIN = 45;      // piksel per detik
        var LAMA_MAKS = 75;          // detik; halaman panjang digulir lebih cepat
        var JEDA_ATAS = 4000;        // diam sebentar di atas sebelum mulai bergulir
        var JEDA_BAWAH = 4000;       // diam sebentar di bawah sebelum pindah halaman
        var JEDA_SENTUH = 20000;     // berhenti selama ini setelah pengunjung berinteraksi

        var status = document.getElementById('expo-status');
        var progres = document.getElementById('expo-progres-isi');
        var mulai = performance.now() + JEDA_ATAS, sampaiBawah = null, sentuh = -Infinity, sebelum = null, posisi = 0;

        window.scrollTo(0, 0);

        function berhenti() {
            sentuh = performance.now();
            sampaiBawah = null;
        }
        ['wheel', 'touchstart', 'pointerdown'].forEach(function (e) {
            window.addEventListener(e, berhenti, { passive: true });
        });
        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { location.href = KELUAR; return; }
            berhenti();
        });

        function jalan(t) {
            var maks = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
            var dt = sebelum === null ? 0 : (t - sebelum) / 1000;
            sebelum = t;

            if (t - sentuh < JEDA_SENTUH) {
                status.textContent = 'Mode Expo dijeda · lanjut dalam ' + Math.ceil((JEDA_SENTUH - (t - sentuh)) / 1000) + ' detik';
                posisi = window.scrollY;
            } else if (t < mulai) {
                status.textContent = 'Mode Expo';
            } else if (posisi < maks - 1) {
                status.textContent = 'Mode Expo';
                posisi = Math.min(maks, posisi + Math.max(KECEPATAN_MIN, maks / LAMA_MAKS) * dt);
                window.scrollTo(0, posisi);
            } else {
                if (sampaiBawah === null) sampaiBawah = t;
                if (t - sampaiBawah > JEDA_BAWAH) { location.href = BERIKUT; return; }
            }

            progres.style.width = (maks ? Math.min(100, posisi / maks * 100) : 100) + '%';
            requestAnimationFrame(jalan);
        }
        requestAnimationFrame(jalan);
    })();
</script>
