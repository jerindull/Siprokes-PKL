{{--
    Grafik batang horizontal sederhana (tanpa library).
    $baris  : koleksi ['label' => ..., 'ini' => angka|null, 'lalu' => angka|null]
    $satuan : satuan indikator (untuk format rupiah)
--}}
@php
    use App\Support\Angka;
    $maks = max(1, $baris->max(fn ($b) => max($b['ini'] ?? 0, $b['lalu'] ?? 0)));
    $adaLalu = $baris->contains(fn ($b) => $b['lalu'] !== null); // sembunyikan batang abu-abu kalau tahun lalu kosong
    $tulis = fn ($v) => $v === null ? '–' : ($satuan === 'rupiah' ? 'Rp' . Angka::singkat($v) : Angka::bulat($v));
@endphp
<div class="legenda">
    @if($adaLalu)<span><i style="background: var(--abu-batang)"></i>{{ $tahunLalu }}</span>@endif
    <span><i style="background: var(--merah)"></i>{{ $tahun }}</span>
</div>
<div class="batang-daftar">
    @foreach($baris as $b)
        <div class="batang-baris" title="{{ $b['label'] }} — {{ $tahun }}: {{ $tulis($b['ini']) }}@if($adaLalu), {{ $tahunLalu }}: {{ $tulis($b['lalu']) }}@endif">
            <div class="batang-label">{{ $b['label'] }}</div>
            <div class="batang-isi">
                <div>
                    <span class="batang ini" style="width: {{ round(($b['ini'] ?? 0) / $maks * 85, 2) }}%"></span>
                    <span class="batang-angka angka">{{ $tulis($b['ini']) }}</span>
                </div>
                @if($adaLalu)
                <div>
                    <span class="batang lalu" style="width: {{ round(($b['lalu'] ?? 0) / $maks * 85, 2) }}%"></span>
                    <span class="batang-angka angka">{{ $tulis($b['lalu']) }}</span>
                </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
