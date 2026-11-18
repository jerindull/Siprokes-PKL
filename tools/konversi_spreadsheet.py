"""
Konversi spreadsheet Profil Kesehatan (format Tableau Dinkes) ke format SIPROKES.

Hasil:
  database/data/puskesmas.csv          nama, kecamatan (+ kolom lokasi yang sudah ada dipertahankan)
  database/data/indikator.csv          menu, sub_menu, nama, satuan, tingkat
  database/data/profil_kesehatan.csv   indikator, puskesmas, tahun, nilai   (semua tahun)
  contoh-csv/profil-kesehatan-<tahun>.csv  file per tahun untuk diupload lewat admin
  tools/laporan_konversi.md            catatan perbaikan & data yang perlu dicek

Cara pakai (butuh Python 3 + openpyxl):
  pip install openpyxl
  python tools/konversi_spreadsheet.py "folder/berisi/spreadsheet"
"""
import collections
import csv
import datetime
import glob
import os
import re
import sys

import openpyxl

SUMBER = sys.argv[1] if len(sys.argv) > 1 else 'data'
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
catatan = []  # isi laporan

# ---------------------------------------------------------------- normalisasi
NAMA_PUSKESMAS = {
    'Gunung pati': 'Gunungpati', 'Karang ayu': 'Karangayu', 'Mangk+C63ang': 'Mangkang',
    'Ngalian': 'Ngaliyan', 'Plamongansari': 'Plamongan Sari',
}
NAMA_KECAMATAN = {
    'Smg Utara': 'Semarang Utara', 'Smg Timur': 'Semarang Timur', 'Semrang Timur': 'Semarang Timur',
    'Smg Barat': 'Semarang Barat', 'Smg Selatan': 'Semarang Selatan', 'Semrang Selatan': 'Semarang Selatan',
    'Smg Tengah': 'Semarang Tengah', 'GajahMungkur': 'Gajahmungkur', 'GunungPati': 'Gunungpati',
}
KECIL = {'dan', 'di', 'pada', 'atau', 'dengan', 'menurut', 'yang'}
SINGKATAN = {'BBLR', 'IMD', 'KN1', 'KN', 'DPT-HB-HIB3', 'KIA', 'SDIDTK', 'MTBS', 'BB/U', 'TB/U', 'BB/TB', 'SD', 'SD/MI',
             'SMP/MTS', 'SMA/MA', 'PD3I', 'COVID-19', 'K1', 'K4', 'K6', 'KF1', 'KF', 'TTD', 'KEK', 'AKDR', 'MOP', 'MOW',
             'MAL', 'PBI', 'APBN', 'APBD', 'PPU', 'PBPU', 'BP', 'PTM', 'DAK', 'DAU', 'DIF', 'KUA', 'SD'}


def judul(teks):
    """'BALITA DILAYANI MTBS' -> 'Balita Dilayani MTBS'. Teks yang sudah huruf campuran dibiarkan."""
    teks = re.sub(r'\s+', ' ', str(teks)).strip()
    if teks != teks.upper():
        return teks
    kata = []
    for i, k in enumerate(teks.split(' ')):
        inti = re.sub(r'[^A-Za-z0-9/+-]', '', k).upper()
        if inti in SINGKATAN or (k.startswith('(') and len(inti) <= 6):
            kata.append(k.upper().replace('HIB', 'Hib').replace('MTS', 'MTs'))
        elif i > 0 and k.lower() in KECIL:
            kata.append(k.lower())
        else:
            kata.append(k[:1].upper() + k[1:].lower())
    return ' '.join(kata)


def tahun(v):
    if isinstance(v, (datetime.date, datetime.datetime)):
        return v.year
    return int(v) if v not in (None, '') else None


perbaikan_ribuan = []


def angka(v, konteks=''):
    """Perbaiki angka yang titik ribuannya terbaca sebagai desimal: 5.575 -> 5575."""
    if v is None or v == '':
        return None
    if isinstance(v, str):
        v = float(v.replace('.', '').replace(',', '.'))
    if isinstance(v, float) and v % 1:
        kali = v * 1000
        if abs(kali - round(kali)) < 1e-6:
            perbaikan_ribuan.append(f'{konteks}: {v} → {int(round(kali))}')
            return int(round(kali))
    return int(v) if float(v).is_integer() else v


def pusk(nama):
    nama = re.sub(r'\s+', ' ', str(nama)).strip()
    return NAMA_PUSKESMAS.get(nama, nama)


def kec(nama):
    nama = re.sub(r'\s+', ' ', str(nama)).strip()
    return NAMA_KECAMATAN.get(nama, nama)


def baca(kata_kunci):
    cocok = [f for f in glob.glob(os.path.join(SUMBER, '**', '*.xlsx'), recursive=True) if kata_kunci.lower() in f.lower()]
    if len(cocok) != 1:
        raise SystemExit(f'File untuk "{kata_kunci}" ditemukan {len(cocok)} kali: {cocok}')
    ws = openpyxl.load_workbook(cocok[0], read_only=True, data_only=True).worksheets[0]
    baris = [r for r in ws.iter_rows(values_only=True) if any(c is not None for c in r)]
    kepala = [str(h).strip() if h else '' for h in baris[0]]
    return [dict(zip(kepala, r)) for r in baris[1:]]


# ---------------------------------------------------------------- penampung
indikator = []  # (menu, sub_menu, nama, satuan, tingkat)
nilai = collections.defaultdict(float)  # (nama, puskesmas|'', tahun) -> nilai
ada = set()
puskesmas = {}


def daftar(menu, sub, nama, satuan, tingkat):
    if nama not in [i[2] for i in indikator]:
        indikator.append((menu, sub, nama, satuan, tingkat))


def tambah(nama, p, th, v, konteks, desimal_asli=False):
    # desimal_asli=True untuk kolom yang memang berisi pecahan (misalnya perkiraan 20% x sasaran)
    v = (round(float(v), 2) if v is not None else None) if desimal_asli else angka(v, konteks)
    if v is None or th is None:
        return
    key = (nama, p or '', th)
    nilai[key] += v
    ada.add(key)


def per_puskesmas(menu, sub, satuan, file, kolom_nilai='Total', kategori=None, nama_tetap=None,
                  ganti=None, kolom_pusk=None, saring=None):
    """Ubah file per puskesmas (bisa ada kolom kategori) jadi indikator per puskesmas."""
    for r in baca(file):
        if saring and not saring(r):
            continue
        kp = kolom_pusk or ('Puskesmas' if 'Puskesmas' in r else 'Nama Puskesmas')
        if not r.get(kp):
            continue
        p = pusk(r[kp])
        if r.get('Kecamatan'):
            puskesmas.setdefault(p, kec(r['Kecamatan']))
        asli = re.sub(r'\s+', ' ', str(r[kategori])).strip() if kategori else ''
        nama = nama_tetap or (ganti or {}).get(asli) or (ganti or {}).get(judul(asli)) or judul(asli)
        daftar(menu, sub, nama, satuan, 'puskesmas')
        tambah(nama, p, tahun(r.get('Tahun')), r[kolom_nilai], f'{file} / {p} / {tahun(r.get("Tahun"))}',
               desimal_asli=kolom_nilai.startswith('Perkiraan'))


def tingkat_kota(menu, sub, satuan, file, kategori, kolom_nilai='Total', awalan='', ganti=None, saring=None):
    for r in baca(file):
        if saring and not saring(r):
            continue
        if not str(r.get(kategori) or '').strip():
            continue
        nama = awalan + judul(r[kategori])
        nama = (ganti or {}).get(nama, nama)
        daftar(menu, sub, nama, satuan, 'kota')
        tambah(nama, None, tahun(r.get('Tahun')), r[kolom_nilai], f'{file} / {tahun(r.get("Tahun"))}')


# ================================================================ KESEHATAN ANAK
A = 'kesehatan_anak'
per_puskesmas(A, 'Kelahiran', 'bayi', 'JUMLAH KELAHIRAN BAYI', kolom_pusk='Nama Puskesmas',
              kategori='Status Kelahiran', ganti={'Hidup': 'Lahir Hidup', 'Mati': 'Lahir Mati'})
tingkat_kota(A, 'Kematian Bayi menurut Jenis Kelamin', 'kasus', 'kematian bayi)', 'Jenis Kelamin', awalan='Kematian Bayi ')
tingkat_kota(A, 'Penyebab Kematian Neonatal (0–28 Hari)', 'kasus', 'penyebab kematian neonatal', 'Penyebab', awalan='Neonatal: ',
             ganti={'Neonatal: Kelainan Cardiovaskular dan Respiratori': 'Neonatal: Kelainan Kardiovaskular dan Respiratori',
                    # 2024 "Kelainan Kongenital" berganti nama di 2025 -> digabung supaya bisa dibandingkan
                    'Neonatal: Kelainan Kongenital': 'Neonatal: Kelainan Kongenital/Malformasi',
                    'Neonatal: Malformasi Kongenital, Deformasi, dan Kelainan Kromosom': 'Neonatal: Kelainan Kongenital/Malformasi'})
tingkat_kota(A, 'Penyebab Kematian Post Neonatal (29 Hari–11 Bulan)', 'kasus', 'penyebab kematian post neonatal', 'Penyebab',
             awalan='Post Neonatal: ', ganti={'Post Neonatal: Pneunomia': 'Post Neonatal: Pneumonia'})
tingkat_kota(A, 'Penyebab Kematian Anak Balita (12–59 Bulan)', 'kasus', 'penyebab kematian anak balita', 'Penyebab', awalan='Anak Balita: ')
per_puskesmas(A, 'Bayi Baru Lahir', 'bayi', 'BBLR) DAN PREMATUR', kategori='Jenis Bayi',
              ganti={'BBLR': 'Bayi Berat Badan Lahir Rendah (BBLR)', 'Prematur': 'Bayi Prematur'})
per_puskesmas(A, 'Bayi Baru Lahir', 'bayi', 'MENDAPAT IMD', nama_tetap='Bayi Baru Lahir Mendapat IMD')
per_puskesmas(A, 'Bayi Baru Lahir', 'bayi', 'kur6 bulan dapat asi', nama_tetap='Bayi <6 Bulan Mendapat ASI Eksklusif')
per_puskesmas(A, 'Kunjungan Neonatal', 'bayi', 'KUNJUNGAN NEONATAL', kategori='Jenis Kunjungan',
              ganti={'KN1': 'Kunjungan Neonatal Pertama (KN1)', 'KN Lengkap': 'Kunjungan Neonatal Lengkap'})
per_puskesmas(A, 'Imunisasi Bayi', 'bayi', 'CAKUPAN IMUNISASI DPT', kategori='Jenis Imunisasi',
              ganti={'DPT-HB-Hib3': 'Imunisasi DPT-HB-Hib3', 'Polio 4*': 'Imunisasi Polio 4', 'Campak Rubela': 'Imunisasi Campak Rubela',
                     'Campak Rubela 2': 'Imunisasi Campak Rubela 2', 'Imunisasi Dasar Lengkap': 'Imunisasi Dasar Lengkap'})
per_puskesmas(A, 'Pelayanan Kesehatan Balita', 'balita', 'PELAYANAN KESEHATAN BALITA', kategori='Cakupan Pelayanan')
per_puskesmas(A, 'Pemberian Vitamin A', 'anak', 'VITAMIN A', kategori='Kategori Bayi',
              ganti={'Bayi 6-11 Bulan': 'Vitamin A Bayi 6–11 Bulan', 'Anak Balita (12-59 Bulan)': 'Vitamin A Anak Balita 12–59 Bulan',
                     'Balita (6-59 Bulan)': 'Vitamin A Balita 6–59 Bulan'})
per_puskesmas(A, 'Status Gizi Balita', 'balita', 'STATUS GIZI BALITA', kategori='Status Gizi Balita',
              ganti={'BALITA BERAT BADAN KURANG (BB/U)': 'Balita Berat Badan Kurang (BB/U)', 'BALITA PENDEK (TB/U)': 'Balita Pendek (TB/U)',
                     'BALITA GIZI KURANG (BB/TB : < -2 s.d -3 SD)': 'Balita Gizi Kurang (BB/TB)',
                     'BALITA GIZI BURUK (BB/TB: < -3 SD)': 'Balita Gizi Buruk (BB/TB)'})
per_puskesmas(A, 'Pelayanan Kesehatan Usia Pendidikan', 'siswa', 'USIA PENDIDIKAN', kategori='Jenjang Sekolah',
              ganti={'SD/MI': 'Pelayanan Kesehatan SD/MI', 'SMP/MTs': 'Pelayanan Kesehatan SMP/MTs', 'SMA/MA': 'Pelayanan Kesehatan SMA/MA'})

# ================================================================ KESEHATAN IBU
I = 'kesehatan_ibu'
# Jumlah ibu hamil & ibu bersalin diambil dari kolom sasaran (satu baris per puskesmas)
per_puskesmas(I, 'Sasaran Ibu', 'orang', 'KOMPLIKASI KEBIDANAN', kolom_nilai='Jumlah Ibu Hamil', nama_tetap='Jumlah Ibu Hamil',
              saring=lambda r: r['Jenis Komplikasi'] == 'Anemia')
per_puskesmas(I, 'Sasaran Ibu', 'orang', 'KB PASCA PERSALINAN', kolom_nilai='Jumlah Ibu Bersalin', nama_tetap='Jumlah Ibu Bersalin',
              saring=lambda r: r['Jenis KB'] == 'Kondom')
per_puskesmas(I, 'Pelayanan Ibu Hamil, Bersalin, dan Nifas', 'orang', 'PADA IBU HAMIL, IBU BERSALIN', kategori='Kunjungan',
              ganti={'K1': 'Ibu Hamil K1', 'K4': 'Ibu Hamil K4', 'K6': 'Ibu Hamil K6', 'Persalinan di Fasyankes': 'Persalinan di Fasyankes',
                     'KF1': 'Ibu Nifas KF1', 'KF Lengkap': 'Ibu Nifas KF Lengkap', 'Ibu Nifas Mendapat Vit A': 'Ibu Nifas Mendapat Vitamin A'})
per_puskesmas(I, 'Imunisasi Td Ibu Hamil', 'orang', 'IMUNISASI Td', kategori='Jenis Imunisasi',
              ganti={k: f'Imunisasi {k}' for k in ['Td1', 'Td2', 'Td3', 'Td4', 'Td5', 'Td2+']})
per_puskesmas(I, 'Tablet Tambah Darah (TTD)', 'orang', 'TABLET TAMBAH DARAH', kategori='Ibu Hamil yang Mendapatkan dan Menkonsumsi',
              ganti={'Ibu Hamil yang Mendapatkan': 'Ibu Hamil Mendapat TTD', 'Ibu Hamil yang Mengkonsumsi': 'Ibu Hamil Mengonsumsi TTD'})
per_puskesmas(I, 'Penanganan Komplikasi Kebidanan', 'orang', 'KOMPLIKASI KEBIDANAN', kolom_nilai='Perkiraan Bumil dengan Komplikasi',
              nama_tetap='Perkiraan Ibu Hamil dengan Komplikasi', saring=lambda r: r['Jenis Komplikasi'] == 'Anemia')
per_puskesmas(I, 'Penanganan Komplikasi Kebidanan', 'orang', 'KOMPLIKASI KEBIDANAN', kolom_nilai='Bumil dengan Komplikasi yang Ditangani',
              nama_tetap='Ibu Hamil dengan Komplikasi Ditangani', saring=lambda r: r['Jenis Komplikasi'] == 'Anemia')
per_puskesmas(I, 'Jenis Komplikasi Kebidanan', 'kasus', 'KOMPLIKASI KEBIDANAN', kategori='Jenis Komplikasi',
              ganti={'Kurang Energi Kronis (KEK)': 'Komplikasi Kurang Energi Kronis (KEK)', 'Infeksi Lainnya': 'Komplikasi Infeksi', 'Infeksi': 'Komplikasi Infeksi', 'Jantung': 'Komplikasi Penyakit Jantung',
                     'Penyakit Jantung': 'Komplikasi Penyakit Jantung', 'Kurang Energi Kronis (KEK)': 'Komplikasi KEK',
                     'Anemia': 'Komplikasi Anemia', 'Perdarahan': 'Komplikasi Perdarahan', 'Tuberkulosis': 'Komplikasi Tuberkulosis',
                     'Malaria': 'Komplikasi Malaria', 'Preklampsia/ Eklamsia': 'Komplikasi Preeklamsia/Eklamsia',
                     'Diabetes Melitus': 'Komplikasi Diabetes Melitus', 'Covid-19': 'Komplikasi COVID-19', 'PREKLAMPSIA/ EKLAMSIA': 'Komplikasi Preeklamsia/Eklamsia',
                     'Penyebab Lainnya': 'Komplikasi Penyebab Lainnya'})
per_puskesmas(I, 'Kematian Ibu', 'kasus', 'KEMATIAN IBU MENURUT KECAMATAN', kolom_pusk='Nama Puskesmas', kategori='Jenis Kematian')
# Penyebab kematian ibu 2025 TIDAK dipakai: isinya sama dengan data komplikasi (lihat laporan)
tingkat_kota(I, 'Penyebab Kematian Ibu', 'kasus', 'KEMATIAN IBU MENURUT PENYEBAB', 'Jenis Penyebab Kematian IBU',
             awalan='Penyebab: ', saring=lambda r: r['Tahun'] != 2025,
             ganti={'Penyebab: KELAINAN JANTUNG dan PEMBULUH DARAH': 'Penyebab: Kelainan Jantung dan Pembuluh Darah'})
per_puskesmas(I, 'KB Pasca Persalinan', 'peserta', 'KB PASCA PERSALINAN', kategori='Jenis KB',
              ganti={k: f'KB Pasca Persalinan {k}' for k in ['Kondom', 'Suntik', 'Pil', 'AKDR', 'MOP', 'MOW', 'Implan', 'MAL']})
per_puskesmas(I, 'KB Aktif Metode Modern', 'peserta', 'PESERTA KB AKTIF', kategori='Jenis Metode KB',
              ganti={k: f'KB Aktif {k}' for k in ['Kondom', 'Suntik', 'Pil', 'AKDR', 'MOP', 'MOW', 'Implan', 'MAL']})
per_puskesmas(I, 'Masalah Peserta KB Aktif', 'peserta', 'PESERTA KB AKTIF', kolom_nilai='Efek Samping Ber-KB', nama_tetap='KB Aktif Mengalami Efek Samping')
per_puskesmas(I, 'Masalah Peserta KB Aktif', 'peserta', 'PESERTA KB AKTIF', kolom_nilai='Kegagalan Ber-KB', nama_tetap='KB Aktif Mengalami Kegagalan')

# ================================================================ USIA PRODUKTIF & LANJUT
U = 'usia_produktif_lanjut'
for nama, f in [('Penduduk Usia Produktif (15–59 Tahun)', 'jumlah penduduk usia produktif'),
                ('Usia Produktif Mendapat Skrining Kesehatan', 'yang mendapat pelayanan skrining'),
                ('Usia Produktif Berisiko', 'Usia 15-59 Tahun yang Beresiko')]:
    per_puskesmas(U, 'Usia Produktif', 'orang', f, nama_tetap=nama)
for nama, f in [('Penduduk Usia Lanjut (60+ Tahun)', 'Jumlah Usia Lanjut (60Tahun+) menurut'),
                ('Usia Lanjut Mendapat Skrining Kesehatan', 'Jumlah Usia Lanjut (60Tahun+) yang mendapat')]:
    per_puskesmas(U, 'Usia Lanjut', 'orang', f, nama_tetap=nama)
for nama, f in [('Catin Terdaftar di KUA/Lembaga Lain', 'catin terdaftar'),
                ('Catin Mendapat Layanan Kesehatan', 'Catin mendapat Layanan'),
                ('Catin Perempuan Anemia', 'Catin Perempuan Anemia'),
                ('Catin Perempuan Kurang Gizi', 'Catin Perempuan Kurang Gizi')]:
    per_puskesmas(U, 'Calon Pengantin (Catin)', 'orang', f, nama_tetap=nama)

# ================================================================ SARANA KESEHATAN
S = 'sarana_kesehatan'
tingkat_kota(S, 'Jumlah Fasilitas Kesehatan', 'unit', 'Sarana-kesehatan', 'Fasilitas Kesehatan', kolom_nilai='Jumlah',
             ganti={'Tempat Praktik Mandiri Pesawat': 'Tempat Praktik Mandiri Perawat'})
for r in baca('Kunjungan)'):
    th = tahun(r['Tahun'])
    for kol, nama in [('Jumlah Kunjungan Rawat Jalan', 'Kunjungan Rawat Jalan'), ('Jumlah Kunjungan Rawat Inap', 'Kunjungan Rawat Inap')]:
        daftar(S, 'Kunjungan Fasilitas Kesehatan', nama, 'kunjungan', 'kota')
        # Tidak diperbaiki otomatis: RS Unimus 2024 tertulis 873.827 (lihat laporan), nilainya dibiarkan apa adanya
        tambah(nama, None, th, r[kol], f'Kunjungan / {r["Fasilitas"]} / {th}', desimal_asli=True)
        if r['Jenis Fasilitas'] == 'Puskesmas':
            daftar(S, 'Kunjungan Puskesmas', nama + ' Puskesmas', 'kunjungan', 'puskesmas')
            tambah(nama + ' Puskesmas', pusk(r['Fasilitas']), th, r[kol], f'Kunjungan / {r["Fasilitas"]} / {th}')
per_puskesmas(S, 'Posyandu dan Posbindu', 'unit', 'posyandu posbindu', kolom_nilai='Jumlah', kategori='Kategori')

# ================================================================ PEMBIAYAAN
P = 'pembiayaan_kesehatan'
for r in baca('P2 (1)'):
    th, v = tahun(r['Tahun']), r['Jumlah Biaya']
    if r['Sumber Biaya'] and v is not None:
        nama = {'APBD KAB/KOTA': 'Anggaran APBD Kab/Kota', 'APBD PROVINSI': 'Anggaran APBD Provinsi', 'APBN': 'Anggaran APBN'}[r['Sumber Biaya']]
        daftar(P, 'Alokasi Anggaran menurut Sumber', nama, 'rupiah', 'kota')
        tambah(nama, None, th, v, f'Anggaran / {th}')
        nama = re.sub(r'\s+', ' ', r['Alokasi Anggaran Kesehatan']).strip()
        daftar(P, 'Alokasi Anggaran menurut Jenis Belanja', nama, 'rupiah', 'kota')
        tambah(nama, None, th, v, f'Anggaran / {th}')
tingkat_kota(P, 'Kepesertaan JKN', 'jiwa', 'P2)', 'Jenis Kepersetaan', kolom_nilai='Jumlah', awalan='Peserta ',
             ganti={'Peserta NON PBI PPU': 'Peserta Non PBI PPU', 'Peserta NON PBI PBPU': 'Peserta Non PBI PBPU',
                    'Peserta NON PBI BP': 'Peserta Non PBI BP'})

# ================================================================ GAMBARAN UMUM (bagian Gherald)
G = 'gambaran_umum'
wilayah = collections.defaultdict(lambda: collections.defaultdict(float))  # tahun -> kolom -> jumlah
for nama, satuan in [('Luas Wilayah', 'km²'), ('Jumlah Kelurahan', 'kelurahan'), ('Jumlah Penduduk', 'jiwa'),
                     ('Jumlah Rumah Tangga', 'rumah tangga'), ('Kepadatan Penduduk', 'jiwa/km²'),
                     ('Rata-Rata Jiwa per Rumah Tangga', 'jiwa')]:
    daftar(G, 'Wilayah dan Penduduk', nama, satuan, 'kota')
for r in baca('Gambaran umum 1'):
    th = tahun(r.get('Tahun'))
    if not th or not r.get('Kecamatan'):
        continue
    k = kec(r['Kecamatan'])
    # Luas wilayah memang pecahan (km²), jadi tidak boleh "diperbaiki" sebagai titik ribuan
    wilayah[th]['luas'] += float(r['Luas Wilayah (km2)'])
    wilayah[th]['kelurahan'] += float(r['Jumlah Kelurahan'])
    wilayah[th]['penduduk'] += float(r['Jumlah Penduduk'])
    wilayah[th]['rumah_tangga'] += float(r['Jumlah Rumah Tangga'] or 0)
    daftar(G, 'Jumlah Penduduk menurut Kecamatan', f'Kecamatan {k}', 'jiwa', 'kota')
    tambah(f'Kecamatan {k}', None, th, r['Jumlah Penduduk'], f'Gambaran Umum / {k} / {th}')
for th, w in wilayah.items():
    tambah('Luas Wilayah', None, th, round(w['luas'], 2), '', desimal_asli=True)
    tambah('Jumlah Kelurahan', None, th, w['kelurahan'], '')
    tambah('Jumlah Penduduk', None, th, w['penduduk'], '')
    tambah('Kepadatan Penduduk', None, th, round(w['penduduk'] / w['luas'], 1), '', desimal_asli=True)
    # Jumlah rumah tangga 2023–2024 tertulis 0 (tidak tersedia), jadi tidak dimasukkan
    if w['rumah_tangga']:
        tambah('Jumlah Rumah Tangga', None, th, w['rumah_tangga'], '')
        tambah('Rata-Rata Jiwa per Rumah Tangga', None, th, round(w['penduduk'] / w['rumah_tangga'], 2), '', desimal_asli=True)

for jk in ['Laki-Laki', 'Perempuan']:
    for r in baca('Gambaran Umum 2'):
        umur = re.sub(r'\s*-\s*', '–', str(r['Kelompok Umur']).strip())
        nama = f'{jk} {umur} Tahun'
        daftar(G, f'Penduduk {jk} menurut Kelompok Umur', nama, 'jiwa', 'kota')
        tambah(nama, None, tahun(r['Tahun']), r[f'Jumlah {jk}'], f'Kelompok Umur / {nama} / {tahun(r["Tahun"])}')

for jk in ['Laki-Laki', 'Perempuan']:
    for r in baca('Gambaran Umum 3'):
        if r['Jenis Kelamin'] != jk:
            continue
        pend = {'Akademi/Dimploma III': 'Akademi/Diploma III'}.get(r['Pendidikan Tertinggi Yang Ditamatkan'],
                                                                  r['Pendidikan Tertinggi Yang Ditamatkan'])
        nama = f'{jk}: {pend}'
        daftar(G, f'Pendidikan Tertinggi Penduduk {jk}', nama, 'jiwa', 'kota')
        tambah(nama, None, tahun(r['Tahun']), r['Jumlah'], f'Pendidikan / {nama} / {tahun(r["Tahun"])}')

# ================================================================ KESEHATAN LINGKUNGAN (bagian Gherald)
L = 'kesehatan_lingkungan'
# Kedua file tidak punya kolom Tahun. Isinya dua blok berurutan: blok pertama 2024, blok kedua 2025
# (baris pertama blok kedua ditandai 2025; total KK Stop BABS blok kedua = total akses sanitasi 2025).
def dua_blok(baris, kunci):
    """Beri tahun 2024 untuk kemunculan pertama setiap kunci, 2025 untuk kemunculan kedua."""
    hitung = collections.Counter()
    for r in baris:
        k = kunci(r)
        hitung[k] += 1
        yield r, {1: 2024, 2: 2025}[hitung[k]]

daftar(L, 'Akses Sanitasi', 'KK dengan Akses Fasilitas Sanitasi', 'KK', 'puskesmas')
akses = [r for r in baca('Akses Sanitasi') if r.get('PUSKESMAS')]  # baris terakhir = total, dilewati
for r, th in dua_blok(akses, lambda r: pusk(r['PUSKESMAS'])):
    tambah('KK dengan Akses Fasilitas Sanitasi', pusk(r['PUSKESMAS']), th, r['KK DENGAN AKSES TERHADAP FASILITAS SANITASI'],
           f'Akses Sanitasi / {r["PUSKESMAS"]} / {th}')

NAMA_STBM = {'KK STOP BABS (SBS)': 'KK Stop Buang Air Besar Sembarangan (SBS)',
             'KK CTPS': 'KK Cuci Tangan Pakai Sabun (CTPS)',
             'KK PAMMRT': 'KK Pengelolaan Air Minum dan Makanan RT (PAMMRT)',
             'KK PSRT': 'KK Pengelolaan Sampah RT (PSRT)',
             'KK PALDRT': 'KK Pengelolaan Limbah Cair RT (PALDRT)',
             'DESA 5 PILAR STBM': 'Kelurahan 5 Pilar STBM'}
# Judul kolom PUSKESMAS dan KECAMATAN di file ini tertukar: kolom "KECAMATAN" berisi nama puskesmas
stbm = baca('Sanitasi Total Berbasis Masyarakat')
for r, th in dua_blok(stbm, lambda r: (pusk(r['KECAMATAN']), r['KATEGORI'])):
    nama = NAMA_STBM[r['KATEGORI']]
    daftar(L, 'Sanitasi Total Berbasis Masyarakat (STBM)', nama, 'kelurahan' if nama.startswith('Kelurahan') else 'KK', 'puskesmas')
    tambah(nama, pusk(r['KECAMATAN']), th, r['JUMLAH'], f'STBM / {r["KECAMATAN"]} / {th}')

# ================================================================ PENGENDALIAN PENYAKIT (bagian Benjamin)
D = 'pengendalian_penyakit'
JK = {'LAKI-LAKI': 'Laki-Laki', 'PEREMPUAN': 'Perempuan', 'Laki-Laki': 'Laki-Laki', 'Perempuan': 'Perempuan'}
per_puskesmas(D, 'Kasus Tuberkulosis (Semua Kasus)', 'kasus', 'SEMUA KASUS TUBERKULOSIS', kategori='Jenis Kelamin',
              ganti={k: f'Kasus TBC {v}' for k, v in JK.items()})
per_puskesmas(D, 'Keberhasilan Pengobatan Tuberkulosis', 'kasus', 'keberhasilan kasus tbc', kategori='Jenis Kelamin',
              ganti={k: f'TBC Berhasil Diobati {v}' for k, v in JK.items()})
# Beberapa baris pneumonia 2025 tertulis dua kali (nilainya 0); hanya kemunculan pertama yang dipakai
sudah = set()
for r in baca('penemuan pneunomia'):
    th, p = tahun(r['Tahun']), pusk(r['Puskesmas'])
    nama = ('Pneumonia Berat ' if r['Kategori'] == 'Pneunomia Berat' else 'Pneumonia ') + JK[r['Jenis Kelamin']]
    if (nama, p, th) in sudah:
        continue
    sudah.add((nama, p, th))
    daftar(D, 'Penemuan Kasus Pneumonia', nama, 'kasus', 'puskesmas')
    tambah(nama, p, th, r['Total'], f'Pneumonia / {p} / {th}')
for r in baca('KASUS DIARE'):
    nama = 'Diare {} {}'.format('Semua Umur' if r['Kategori'] == 'SEMUA UMUR' else 'Balita',
                                'Dilayani' if r['Pelayanan'] == 'DILAYANI' else 'Mendapat Oralit')
    daftar(D, 'Penderita Diare yang Dilayani', nama, 'penderita', 'puskesmas')
    tambah(nama, pusk(r['Puskesmas']), tahun(r['Tahun']), r['Total'], f'Diare / {r["Puskesmas"]}')
per_puskesmas(D, 'Kasus Baru Kusta', 'kasus', 'KASUS BARU KUSTA', kolom_pusk='PUSKESMAS', kolom_nilai='TOTAL',
              kategori='JENIS KELAMIN', ganti={k: f'Kasus Baru Kusta {v}' for k, v in JK.items()})
per_puskesmas(D, 'Penderita Kusta Selesai Berobat (RFT)', 'penderita', 'Kusta PB & MB', kolom_pusk='PUSKESMAS',
              kolom_nilai='JML PENDERITA RFT', kategori='PENDERITA KUSTA SELESAI BEROBAT',
              ganti={'KUSTA (PB)': 'Kusta PB Selesai Berobat', 'KUSTA (MB)': 'Kusta MB Selesai Berobat'})
for r in baca('hiv menurut jenis kelamin.xlsx'):
    jk = JK[r['Jenis Kelamin']]
    umur = re.sub(r'\s*-\s*', '–', str(r['Kelompok Umur']).replace(' TAHUN', '').strip()).replace('≤ ', '≤').replace('≥ ', '≥')
    nama = f'HIV {jk} {umur} Tahun'
    daftar(D, f'Kasus HIV pada {jk} menurut Kelompok Umur', nama, 'kasus', 'kota')
    tambah(nama, None, tahun(r['Tahun']), r['Total'], f'HIV / {nama}')
per_puskesmas(D, 'Pemeriksaan Hepatitis pada Ibu Hamil', 'orang', 'Diperiksa Hepatitis', kolom_pusk='PUSKESMAS',
              kolom_nilai='TOTAL', nama_tetap='Ibu Hamil Diperiksa Hepatitis')

# ================================================================ SDM KESEHATAN (bagian Benjamin)
K = 'sdm_kesehatan'
NAMA_TENAGA = {'DR SPESIALIS': 'Dokter Spesialis', 'TENAGA KESEHATAN LLINGKUNGAN': 'Tenaga Kesehatan Lingkungan',
               'TENAGA PSIKOLOGIS KLINIS': 'Tenaga Psikologi Klinis', 'TENAGA PSIKOLOGI KLINIS': 'Tenaga Psikologi Klinis'}
NAMA_UNIT = {'Ngemplak S': 'Ngemplak Simongan', 'Plamongan sari': 'Plamongan Sari'}
unit_dilewati = collections.Counter()
for r in baca('file_excel_preprocessed (1)'):
    th = tahun(r.get('Tahun'))
    if not th:
        continue
    kat = re.sub(r'\s+', ' ', str(r['Tenaga Kesehatan'])).strip()
    tenaga = NAMA_TENAGA.get(kat) or judul(kat)
    unit = re.sub(r'\s+', ' ', str(r['Unit Kerja'])).strip()
    if str(r['Jenis Unit Kerja']).strip() == 'Puskesmas':
        p = re.sub(r'^Puskesmas ', '', unit)
        p = NAMA_UNIT.get(p, p)
        if p not in puskesmas:  # nama puskesmas yang tidak dikenal tidak dimasukkan (lihat laporan)
            unit_dilewati[(p, th)] += 1
            continue
        daftar(K, 'Tenaga Kesehatan di Puskesmas', tenaga, 'tenaga', 'puskesmas')
        tambah(tenaga, p, th, r['Total'], f'SDM / {unit} / {th}')
    else:
        nama = f'{tenaga} di Rumah Sakit'
        daftar(K, 'Tenaga Kesehatan di Rumah Sakit', nama, 'tenaga', 'kota')
        tambah(nama, None, th, r['Total'], f'SDM / {unit} / {th}')
print('Unit SDM dilewati:', dict(unit_dilewati))

# ---------------------------------------------------------------- buang indikator yang selalu 0
selalu_nol = [i[2] for i in indikator if not any(v for (n, _, _), v in nilai.items() if n == i[2])]
indikator = [i for i in indikator if i[2] not in selalu_nol]

# ---------------------------------------------------------------- tulis hasil
os.makedirs(os.path.join(ROOT, 'database', 'data'), exist_ok=True)
os.makedirs(os.path.join(ROOT, 'contoh-csv'), exist_ok=True)

# Kolom lokasi (alamat, koordinat, telepon, layanan) diisi terpisah untuk fitur "Cari Puskesmas".
# Kalau puskesmas.csv sudah ada, kolom itu dipertahankan supaya tidak hilang saat konversi diulang.
KOLOM_LOKASI = ['alamat', 'latitude', 'longitude', 'telepon', 'rawat_inap', 'layanan_24_jam']
path_pkm = os.path.join(ROOT, 'database', 'data', 'puskesmas.csv')
lokasi_lama = {}
if os.path.exists(path_pkm):
    with open(path_pkm, newline='', encoding='utf-8-sig') as f:
        lokasi_lama = {r['nama']: r for r in csv.DictReader(f)}

with open(path_pkm, 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f)
    w.writerow(['nama', 'kecamatan'] + KOLOM_LOKASI)
    for p, k in sorted(puskesmas.items(), key=lambda x: (x[1], x[0])):
        lama = lokasi_lama.get(p, {})
        w.writerow([p, k] + [lama.get(c, '') for c in KOLOM_LOKASI])

with open(os.path.join(ROOT, 'database', 'data', 'indikator.csv'), 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f)
    w.writerow(['menu', 'sub_menu', 'nama', 'satuan', 'tingkat'])
    w.writerows(indikator)

tak_dikenal = {p for (_, p, _) in nilai if p and p not in puskesmas}
if tak_dikenal:
    raise SystemExit(f'Nama puskesmas tidak dikenal: {sorted(tak_dikenal)}')

urut = {i[2]: n for n, i in enumerate(indikator)}
tingkat = {i[2]: i[4] for i in indikator}
baris = sorted(((n, p, t, v) for (n, p, t), v in nilai.items() if n in urut and (n, p, t) in ada),
               key=lambda x: (x[2], urut[x[0]], x[1]))
fmt = lambda v: str(int(v)) if float(v).is_integer() else str(round(v, 2))

with open(os.path.join(ROOT, 'database', 'data', 'profil_kesehatan.csv'), 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f)
    w.writerow(['indikator', 'puskesmas', 'tahun', 'nilai'])
    for n, p, t, v in baris:
        w.writerow([n, p, t, fmt(v)])

for th in sorted({b[2] for b in baris}):
    with open(os.path.join(ROOT, 'contoh-csv', f'profil-kesehatan-{th}.csv'), 'w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['indikator', 'puskesmas', 'tahun', 'nilai'])
        for n, p, t, v in baris:
            if t == th:
                w.writerow([n, p, t, fmt(v)])

# ---------------------------------------------------------------- ringkasan
per_tahun = collections.Counter(b[2] for b in baris)
print(f'Puskesmas: {len(puskesmas)} | Indikator: {len(indikator)} (dibuang karena selalu 0: {len(selalu_nol)}) | Baris data: {len(baris)}')
print('Baris per tahun:', dict(sorted(per_tahun.items())))
print('Indikator per menu:', dict(collections.Counter(i[0] for i in indikator)))
print('Perbaikan titik ribuan:', len(perbaikan_ribuan))
with open(os.path.join(ROOT, 'tools', 'perbaikan_titik_ribuan.txt'), 'w', encoding='utf-8') as f:
    f.write('Angka yang titik ribuannya terbaca sebagai desimal dan diperbaiki otomatis (x1000):\n\n')
    f.write('\n'.join(perbaikan_ribuan) + '\n')
    f.write('\nIndikator yang dibuang karena nilainya 0 di semua tahun:\n' + '\n'.join(selalu_nol) + '\n')
