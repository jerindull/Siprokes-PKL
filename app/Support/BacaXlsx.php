<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use ZipArchive;

/**
 * Pembaca file Microsoft Excel (.xlsx) sederhana.
 *
 * File .xlsx sebenarnya arsip ZIP berisi berkas XML. Kelas ini membukanya dengan ZipArchive lalu membaca XML-nya
 * dengan DOM. Sengaja tidak memakai stream "zip://" (seperti OpenSpout), karena cara itu gagal di sebagian
 * instalasi PHP Windows. Hasil rumus diambil dari nilai yang tersimpan, sama seperti yang terlihat di Excel.
 */
class BacaXlsx
{
    /**
     * Baca semua sheet di file .xlsx, berurutan seperti di Excel.
     *
     * @return array<int, array<int, array<int, mixed>>> [sheet][baris][kolom] = nilai sel
     */
    public static function baca(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('pastikan file berformat .xlsx yang valid (file tidak bisa dibuka sebagai Excel)');
        }

        try {
            $workbook = self::xml($zip, 'xl/workbook.xml');
            if (! $workbook) {
                throw new \RuntimeException('pastikan file berformat .xlsx yang valid (isi workbook tidak ditemukan)');
            }

            // Lokasi berkas tiap sheet: workbook.xml (urutan + id) → workbook.xml.rels (id → nama berkas)
            $lokasi = [];
            if ($rels = self::xml($zip, 'xl/_rels/workbook.xml.rels')) {
                foreach ($rels->query('//*[local-name()="Relationship"]') as $r) {
                    $target = $r->getAttribute('Target');
                    $lokasi[$r->getAttribute('Id')] = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                }
            }

            // Teks yang dipakai bersama (sel teks hanya menyimpan nomor urut teks)
            $teksBersama = [];
            if ($ss = self::xml($zip, 'xl/sharedStrings.xml')) {
                foreach ($ss->query('//*[local-name()="si"]') as $si) {
                    $teksBersama[] = self::gabungTeks($ss, $si);
                }
            }

            $hasil = [];
            $nomor = 1;
            foreach ($workbook->query('//*[local-name()="sheets"]/*[local-name()="sheet"]') as $sheet) {
                $id = null;
                foreach ($sheet->attributes as $atribut) {
                    if ($atribut->localName === 'id') {
                        $id = $atribut->value;
                    }
                }
                $berkas = $lokasi[$id] ?? 'xl/worksheets/sheet' . $nomor . '.xml';
                $nomor++;
                $xml = self::xml($zip, $berkas);
                if (! $xml) {
                    continue;
                }

                $baris = [];
                foreach ($xml->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $row) {
                    $isi = [];
                    $kolomBerikut = 0;
                    foreach ($xml->query('./*[local-name()="c"]', $row) as $c) {
                        $ref = $c->getAttribute('r');
                        $kolom = $ref !== '' ? self::nomorKolom($ref) : $kolomBerikut;
                        $kolomBerikut = $kolom + 1;
                        $isi[$kolom] = self::nilaiSel($xml, $c, $teksBersama);
                    }
                    if ($isi) {
                        $penuh = array_fill(0, max(array_keys($isi)) + 1, null);
                        $baris[] = array_replace($penuh, $isi);
                    }
                }
                $hasil[] = $baris;
            }

            return $hasil;
        } finally {
            $zip->close();
        }
    }

    private static function xml(ZipArchive $zip, string $nama): ?DOMXPath
    {
        $isi = $zip->getFromName($nama);
        if ($isi === false) {
            return null;
        }
        $dom = new DOMDocument;
        if (! @$dom->loadXML($isi, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE)) {
            throw new \RuntimeException("pastikan file berformat .xlsx yang valid (bagian {$nama} rusak)");
        }

        return new DOMXPath($dom);
    }

    /** Gabungkan teks dalam satu sel/teks bersama, termasuk teks berformat (bold, warna, dll.). */
    private static function gabungTeks(DOMXPath $xml, \DOMNode $node): string
    {
        $teks = '';
        foreach ($xml->query('.//*[local-name()="t" and not(ancestor::*[local-name()="rPh"])]', $node) as $t) {
            $teks .= $t->textContent;
        }

        return $teks;
    }

    private static function nilaiSel(DOMXPath $xml, \DOMElement $c, array $teksBersama): mixed
    {
        $jenis = $c->getAttribute('t');
        if ($jenis === 'inlineStr') {
            return self::gabungTeks($xml, $c);
        }
        $v = $xml->query('./*[local-name()="v"]', $c)->item(0)?->textContent;
        if ($v === null) {
            return null;
        }

        return match ($jenis) {
            's' => $teksBersama[(int) $v] ?? '',
            'b' => $v === '1',
            'e' => null,
            'str' => $v,
            default => is_numeric($v) ? (preg_match('/^-?\d+$/', $v) ? (int) $v : (float) $v) : $v,
        };
    }

    /** "C12" → 2 (kolom A = 0). */
    private static function nomorKolom(string $ref): int
    {
        $huruf = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $n = 0;
        foreach (str_split($huruf) as $h) {
            $n = $n * 26 + (ord($h) - 64);
        }

        return max(0, $n - 1);
    }

}
