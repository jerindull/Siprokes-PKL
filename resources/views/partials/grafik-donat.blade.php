{{--
    Grafik donat dengan CSS conic-gradient (tanpa library).
    $baris : koleksi ['label' => ..., 'ini' => angka|null]
--}}
@php
    use App\Support\Angka;
    $warna = ['#dc2626', '#2563eb', '#16a34a', '#f59e0b', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];
    $total = max(1, $baris->sum(fn ($b) => $b['ini'] ?? 0));
    $mulai = 0;
    $irisan = [];
    foreach ($baris->values() as $i => $b) {
        $persen = ($b['ini'] ?? 0) / $total * 100;
        $irisan[] = $warna[$i % count($warna)] . ' ' . round($mulai, 3) . '% ' . round($mulai + $persen, 3) . '%';
        $mulai += $persen;
    }
@endphp
<div class="donat-wadah">
    <div class="donat" role="img" aria-label="Proporsi {{ $judul ?? '' }}" style="background: conic-gradient({{ implode(', ', $irisan) }})"></div>
    <ul class="donat-legenda">
        @foreach($baris->values() as $i => $b)
            <li>
                <i style="background: {{ $warna[$i % count($warna)] }}"></i>
                <span>{{ $b['label'] }}</span>
                <span class="angka"><b>{{ str_replace('.', ',', number_format(($b['ini'] ?? 0) / $total * 100, 1)) }}%</b></span>
            </li>
        @endforeach
    </ul>
</div>
