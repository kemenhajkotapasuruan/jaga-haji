# Product Requirements Document (PRD)
# JAGA HAJI — Jaringan Pemantauan & Mitigasi Jamaah Haji

| Informasi Dokumen | Detail |
| :--- | :--- |
| **Nama Produk** | JAGA HAJI (Jaringan Pemantauan & Mitigasi Jamaah Haji) |
| **Versi Dokumen** | 1.1 |
| **Tanggal** | 4 Desember 2026 |
| **Target Stack** | Laravel 11/12 (PHP 8.3+), Filament v3 (Livewire 3 + Tailwind CSS + Alpine.js), ApexCharts (`leandrocfe/filament-apex-charts`), MySQL 8 / MariaDB (Laragon) |
| **Referensi Data** | Data Operasional Jamaah Haji Kota Pasuruan (10 Dataset Excel: Wilayah, KBIHU, Reguler/Estimasi, Monitoring Lapangan, Pelunasan BPIH, Cadangan, Istithaah, Verifikasi Paspor/BioVisa, Penggabungan Mahram, dan Mutasi) |

---

## 1. Latar Belakang & Permasalahan

Penyelenggaraan operasional pra-keberangkatan jamaah haji (tingkat Kantor Kementerian Haji dan Umrah Kota Pasuruan) melibatkan banyak sumber data dan pemangku kepentingan: Siskohat, Siskohatkes (Dinas Kesehatan), Bank Penerima Setoran (BPS-BPIH), Imigrasi/BioVisa, KUA Kecamatan, hingga KBIHU.

Berdasarkan analisis terhadap dataset Excel operasional yang digunakan saat ini, ditemukan beberapa permasalahan utama yang menghambat pemantauan dan mitigasi:

1. **Fragmentasi Data di Banyak Sheet Excel**: Data satu jamaah (berdasarkan `No. Porsi`) tersebar di minimal 7–8 file/sheet terpisah (Estimasi Berangkat, Pemetaan Lapangan, Pelunasan BPIH, Cadangan, Istithaah Kesehatan, Verifikasi Paspor/BioVisa, Penggabungan Mahram, dan Mutasi).
2. **Keterlambatan Deteksi Risiko Gagal Berangkat**: Belum ada sistem peringatan dini (*early warning*) otomatis untuk mendeteksi jamaah yang berstatus `Berangkat` tetapi:
   - Berstatus `TIDAK MEMENUHI SYARAT ISTITHAAH KESEHATAN HAJI` atau belum periksa kesehatan.
   - Berkas paspor/BioVisa berstatus `Tolak` atau `Diperbaiki` (foto buram/terpotong, nama 1 suku kata belum endorsement, beda tanggal lahir, nomor paspor BioVisa tidak sesuai).
   - Belum melakukan pelunasan BPIH menjelang batas waktu.
   - Lansia tanpa pendamping atau menunggu penggabungan mahram.
3. **Anomali dan Inkonsistensi Data (Data Quality Issues)** yang teridentifikasi langsung dari dataset Excel:
   - **Duplikasi No. Porsi**: Contoh `1300718357` muncul dua kali pada sheet Reguler untuk dua jamaah berbeda (seharusnya baris kedua adalah `1300718743` sesuai sheet Monitoring).
   - **Kerusakan Format NIK**: Diawali tanda petik (`'3575...`), terkonversi menjadi notasi ilmiah Excel (`3,58E+15`), panjang tidak 16 digit, atau terisi teks nama (`UMI KULSUM`).
   - **Format Tanggal & Nominal Campuran**: Ditemukan format `YYYY-MM-DD`, `DD/MM/YYYY`, `DD\MM\YYYY`, tanggal teks Indonesia (`21 Januari 2008`), serta nilai sentinel `1900-01-01`.
   - **Mismatch Identitas Lintas Sheet**: Perbedaan jenis kelamin atau nama jamaah pada `No. Porsi` yang sama akibat proses pelimpahan porsi (contoh: `1300646310`, `1300685670`, `1300736263`) yang belum tersinkronisasi.
   - **Kontak Tidak Valid**: Kolom `No. HP` dan `No. Tlp` banyak berisi placeholder (`0`, `1`, `2`, `3`, `-`, `--`), menyulitkan petugas saat konfirmasi mitigasi.
   - **Standarisasi Master Data**: Penulisan KBIHU tidak seragam (`KBIHU ASSALAM` vs `ASSALAM`, `KBIHU AL-KAUTSAR` vs `AL KAUTSAR`), bahkan status `WAFAT` tercatat pada kolom KBIHU di sheet Cadangan.

---

## 2. Tujuan Produk & Indikator Keberhasilan (KPI)

### 2.1 Tujuan
- Membangun **Single Source of Truth** data jamaah haji berbasis Laravel yang mengintegrasikan seluruh siklus pra-keberangkatan dalam satu database relasional.
- Menyediakan **Sistem Mitigasi Proaktif** yang mendeteksi anomali, hambatan kesehatan, dokumen, dan pelunasan secara otomatis beserta pelacakan tindak lanjutnya.
- Mempercepat proses **ETL / Rekonsiliasi Excel** dari Siskohat, Siskohatkes, BPS-BPIH, dan Verifikasi Visa tanpa menimpa data historis secara tidak sengaja.
- Menyediakan **Dashboard Real-Time** per wilayah (Kecamatan/Kelurahan), per KBIHU, dan per tahapan kesiapan keberangkatan.

### 2.2 Key Performance Indicators (KPI)
| Metrik | Target |
| :--- | :--- |
| Waktu rekonsiliasi update data (Pelunasan/Istithaah/Visa) | < 5 menit per unggahan file Excel |
| Deteksi otomatis kasus risiko (Tolak Visa, Tidak Istithaah, Data Anomali) | 100% teridentifikasi otomatis pasca-sinkronisasi |
| Kelengkapan kontak aktif jamaah berstatus `Berangkat` | >= 98% terverifikasi |
| Waktu penyelesaian tiket mitigasi dokumen (`Tolak`/`Diperbaiki`) | <= 3 hari kerja sejak terdeteksi |
| Akurasi konsistensi data (`No. Porsi`, NIK 16 digit, relasi wilayah/KBIHU) | 100% tervalidasi pada level aplikasi & database |

---

## 3. Pengguna & Hak Akses (User Roles & RBAC)

| Role | Deskripsi | Hak Akses Utama |
| :--- | :--- | :--- |
| **Super Admin (Operator Kemenhaj)** | Pengelola utama sistem di Kemenhaj Kab/Kota | Akses penuh: manajemen user & role, konfigurasi musim haji, master data, import/rekonsiliasi Excel, approval penggabungan/mutasi, audit log. |
| **Petugas / Verifikator PHU** | Staf operasional harian PHU | CRUD data jamaah, input hasil monitoring lapangan, import data berkala, kelola tiket mitigasi, input usulan penggabungan & mutasi, cetak laporan. |
| **Petugas Lapangan / KUA** | Petugas pemetaan di tingkat Kecamatan (4 Kecamatan) | Melihat & memperbarui status konfirmasi keberangkatan, alasan tunda, nomor HP aktif, serta menindaklanjuti tiket mitigasi sesuai kecamatan tugasnya. |
| **Admin KBIHU** | Pengurus KBIHU terdaftar (6 KBIHU) | Read-only profil jamaah binaannya, memantau status pelunasan/istithaah/paspor/BioVisa jamaahnya, dan memperbarui progres tindak lanjut mitigasi jamaah binaannya. |
| **Pimpinan (Kepala Kantor)** | Pengambil keputusan / Eksekutif | Akses dashboard eksekutif (read-only), analitik grafik, progres penyerapan kuota, dan unduh laporan rekapitulasi. |

---

## 4. Ruang Lingkup Fitur (Functional Requirements)

### 4.1 Manajemen Musim Haji & Master Data
- **Musim Haji (`hajj_seasons`)**: Mendukung multi-tahun (contoh: 1447 H / 2026 M, 1448 H / 2027 M, 1449 H / 2028 M) lengkap dengan konfigurasi besaran BPIH default, kuota reguler/lansia/cadangan, dan tenggat waktu (deadline pelunasan, batas pengumpulan paspor).
- **Master Wilayah**: Relasi berjenjang Provinsi → Kabupaten/Kota → Kecamatan (4 Kecamatan di Kota Pasuruan: Gadingrejo, Purworejo, Bugul Kidul, Panggungrejo) → Kelurahan/Desa (34 Kelurahan) beserta Kode Pos.
- **Master KBIHU**: Daftar KBIHU (Assalam, Makkah Madinah, Al-Kautsar, Rosana, Nurul Anwar, Al Abrar, Non KBIHU) lengkap dengan nama alias untuk pencocokan saat import Excel.
- **Master Bank & Cabang BPS-BPIH**: Kode Bank (`451`, `114`, `147`, dll.), Nama Bank (BSI, Bank Muamalat, Bank Jatim, Mega Syariah, BSN), Kode Cabang/User (`Z054S3`, `F047K1`, `N926S7`, `L023D7`, dll.), dan Nama Cabang.
- **Master Referensi Lain**: Pekerjaan (dengan kode Siskohat), Pendidikan (dengan kode Siskohat), Embarkasi (`SUB`, dll.), dan Kategori Alasan Tunda (`Faktor Ekonomi/Finansial`, `Menunggu Pasangan/Mahram`, `Sudah Pernah Haji`, `Kondisi Kesehatan`, `Wafat`, `Lainnya`).

### 4.2 Manajemen Data Induk Jamaah (Master Pilgrim Registry)
- Pengelolaan profil lengkap jamaah dengan `no_porsi` sebagai identitas bisnis utama:
  - **Identitas & Demografi**: No. Porsi, No. SPPH, NIK (validasi 16 digit), Nama Lengkap, Nama Ayah/Orangtua, Nama di Paspor, Jenis Kelamin, Tempat & Tanggal Lahir, Usia (dihitung dinamis), Golongan Darah (`A`, `B`, `AB`, `O`, `X`), Pekerjaan, Pendidikan.
  - **Domisili & Kontak**: Alamat, RT, RW, Kelurahan, Kecamatan, Kode Pos, Kab/Kota, Provinsi, No. Telp, No. HP/WhatsApp (dengan status validitas kontak).
  - **Klasifikasi & Kepersertaan Musim**: Kategori Kuota (`URUT_PORSI`, `LANSIA`, `LUNAS_TUNDA`, `CADANGAN`), Tahun Hijriah & Estimasi Tahun Berangkat, KBIHU, Status Haji (`BELUM`/`SUDAH`), Status Aktif Siskohat, Tanggal Daftar, Tanggal Pelimpahan Porsi (beserta riwayat jika nama berubah karena pelimpahan).
  - **Status Konfirmasi Lapangan**: `BELUM_KONFIRMASI`, `BERANGKAT`, `TUNDA`, `BATAL`, `WAFAT`, disertai kategori & catatan `alasan_tunda`.
  - **Kloterisasi & Logistik**: Embarkasi, Kloter, Rombongan, Regu, dan status penerimaan Koper.

### 4.3 Monitoring Kesiapan Keberangkatan (5-Stage Readiness Pipeline)
Setiap jamaah yang dijadwalkan pada musim berjalan dipantau progresnya dalam 5 tahapan terukur:

1. **Tahap 1 — Konfirmasi Keberangkatan**: Pemetaan awal oleh petugas/KBIHU apakah jamaah siap `Berangkat`, `Tunda` (wajib isi alasan), `Batal`, atau `Wafat`.
2. **Tahap 2 — Istithaah Kesehatan (Siskohatkes)**:
   - Status: `BELUM_PERIKSA`, `MEMENUHI_SYARAT`, `MEMENUHI_DENGAN_PENDAMPINGAN`, `TIDAK_MEMENUHI_SYARAT`.
   - Tanggal pemeriksaan/sinkronisasi & catatan medis non-sensitif (misal kebutuhan kursi roda/pendampingan).
3. **Tahap 3 — Pelunasan BPIH (BPS-BPIH)**:
   - Rekening BPS-BPIH, Setoran Awal (`20.000.000` / `25.000.000`), Biaya BPIH, Jumlah Setoran Sebelumnya, Nilai Manfaat, Biaya Visa, Jumlah Pelunasan, Status Bayar (`CICIL` / `LUNAS`), Tanggal Lunas, Keterangan Lunas Tunda (`1446`, `1447`), dan flag Cadangan.
4. **Tahap 4 — Paspor, BioVisa & Verifikasi Dokumen**:
   - **Data Paspor**: Status pengumpulan paspor (`Belum` / `Sudah`), No. Paspor, Tanggal Pengumpulan, Tanggal Pengiriman ke Kanwil/Pusat, Status Terkirim (`Belum` / `Sudah`), Tanggal Expired Paspor.
   - **Data BioVisa**: Status BioVisa (`Belum` / `Sudah`), No. BioVisa, Tanggal BioVisa.
   - **Checklist Dokumen Verifikasi**: Paspor, Endorsement, Bukti Pelunasan, Vaksin Meningitis, Vaksin Covid-19, KITAS, Dokumen Pendukung (Suket Kanwil/Beda Nama), Foto, dan Upload Dokumen (`V` / catatan anomali).
   - **Hasil Verifikasi**: Status (`BELUM_PASPOR`, `MENUNGGU_VERIFIKASI`, `TERIMA`, `DIPERBAIKI`, `TOLAK`), Tanggal Verifikasi, Nama Petugas Verifikasi, dan Keterangan/Catatan Penolakan.
5. **Tahap 5 — Kloterisasi & Kesiapan Akhir**: Penempatan Kloter, Rombongan, Regu, status Koper, dan indikator **Ready-to-Fly** (semua tahap hijau).

### 4.4 Modul Mitigasi Risiko & Early Warning System (Fitur Inti)
Sistem secara otomatis menjalankan **Mitigation Rules Engine** setiap kali ada pembaruan data atau import Excel, lalu menghasilkan *Alert / Kasus Mitigasi* berdasarkan tingkat keparahan:

| Kode Rule | Kategori Risiko | Kondisi Pemicu Otomatis | Level Prioritas | Rekomendasi Aksi Mitigasi |
| :--- | :--- | :--- | :---: | :--- |
| `MIT-KES-01` | Kesehatan | Status `BERANGKAT`, namun Istithaah = `TIDAK_MEMENUHI_SYARAT` | **Kritis** | Koordinasi Dinkes/keluarga untuk evaluasi ulang, tunda, atau pelimpahan porsi. |
| `MIT-KES-02` | Kesehatan | Status `BERANGKAT`, namun Istithaah = `BELUM_PERIKSA` mendekati jadwal pelunasan | **Tinggi** | Hubungi jamaah/KBIHU untuk segera pemeriksaan di Puskesmas/RS rujukan. |
| `MIT-KES-03` | Kesehatan | Istithaah = `MEMENUHI_DENGAN_PENDAMPINGAN` | **Sedang** | Tandai kebutuhan pendampingan, cek apakah sudah ada mahram/pendamping dalam 1 kloter. |
| `MIT-DOK-01` | Dokumen/Visa | Verifikasi = `TOLAK` atau `DIPERBAIKI` | **Kritis** | Tindak lanjuti catatan verifikator (upload ulang foto/paspor, endorsement, suket kanwil). |
| `MIT-DOK-02` | Dokumen/Visa | Status `BERANGKAT` & sudah `LUNAS`, namun `Paspor = Belum` atau `BioVisa = Belum` | **Tinggi** | Penjadwalan pembuatan paspor kolektif / perekaman BioVisa. |
| `MIT-DOK-03` | Dokumen/Visa | `tgl_paspor_expired` < 6 bulan dari estimasi tanggal keberangkatan | **Kritis** | Wajib perpanjangan paspor segera. |
| `MIT-FIN-01` | Pelunasan | Status `BERANGKAT` & sudah Istithaah, namun `Pelunasan = Belum Lunas` | **Tinggi** | Pengingat pelunasan ke jamaah/KBIHU sebelum penutupan tahap pelunasan. |
| `MIT-DAT-01` | Kualitas Data | NIK tidak 16 digit / rusak (`E+15` / huruf) atau `No. HP` kosong/tidak valid | **Sedang** | Verifikasi KTP/KK fisik dan pembaruan nomor WhatsApp aktif. |
| `MIT-DAT-02` | Kualitas Data | Perbedaan nama/tgl lahir/JK antara data Siskohat, Paspor, dan Pelunasan (misal `BEDA TGL LAHIR`) | **Tinggi** | Proses pembetulan data Siskohat atau penerbitan Surat Keterangan (Suket) Kanwil. |
| `MIT-LAN-01` | Lansia | Kategori `LANSIA` atau usia >= 65 tahun, status `BERANGKAT`, belum terhubung penggabungan pendamping | **Sedang** | Penawaran skema pendampingan lansia / penggabungan anak kandung. |

**Manajemen Tiket Mitigasi (`mitigation_cases` & `mitigation_logs`)**:
- Setiap temuan otomatis (atau temuan manual petugas) dibuatkan tiket mitigasi dengan status: `OPEN`, `IN_PROGRESS`, `WAITING_JAMAAH`, `RESOLVED`, `CLOSED`.
- Penugasan (*assign*) ke Petugas PHU, Petugas KUA Kecamatan, atau Admin KBIHU.
- Tombol cepat **Hubungi via WhatsApp (`wa.me`)** dengan template pesan otomatis sesuai masalahnya (misal pengingat revisi foto paspor buram).
- Riwayat kronologis tindak lanjut + unggah bukti penyelesaian (scan suket, foto paspor baru, bukti setor lunas).
- Auto-resolve jika hasil import data terbaru menunjukkan kondisi sudah terpenuhi (misal status verifikasi berubah dari `Tolak` → `Terima`).

### 4.5 Modul Penggabungan Mahram & Pendamping Lansia
Mengacu pada struktur sheet Penggabungan:
- Input & pelacakan pengajuan penggabungan porsi:
  - **Porsi Awal** (jamaah yang berhak berangkat tahun berjalan — bisa berasal dari dalam kota maupun luar kab/kota seperti Kab. Pasuruan, Kab. Malang, Kab. Pacitan).
  - **Porsi Gabung** (pendamping/mahram).
  - **Jenis Penggabungan**: `MAHRAM SUAMI/ISTRI`, `MAHRAM ORTU/ANAK KANDUNG`, `LANSIA ANAK KANDUNG`.
  - **Administrasi Surat**: No. Surat, Tgl. Surat, Petugas Entry, Tgl. Diusulkan.
  - **Lampiran Digital**: Upload berkas dokumen gabungan (PDF), Foto Jamaah Awal, Foto Jamaah Gabung.
  - **Alur Persetujuan**: `DIUSULKAN` → `DISETUJUI` (mencatat `tgl_disetujui` & `approve_user`) atau `DITOLAK` (mencatat `tgl_tolak`, `tolak_user`, & keterangan).

### 4.6 Modul Mutasi / Pindah Domisili & Embarkasi
Mengacu pada struktur sheet Mutasi:
- Pencatatan permohonan mutasi jamaah keluar/masuk antar Kabupaten/Kota atau antar Provinsi/Embarkasi.
- Data: No. Porsi, Kab/Provinsi/Embarkasi Asal → Kab/Provinsi/Embarkasi Tujuan, Bank & Cabang BPS, Alasan Mutasi (`PINDAH DOMISILI`, dll.), Tgl. Input, No. Surat, Tgl. Surat, File Surat Mutasi, dan Status (`DIAJUKAN`, `DIPROSES`, `SELESAI`, `DITOLAK`).
- Jika mutasi keluar disetujui, status jamaah pada kuota lokal otomatis ditandai agar tidak dihitung ganda dalam target pelunasan daerah.

### 4.7 Modul Import, Cleansing & Rekonsiliasi Excel (Multi-Source ETL)
Karena data sumber berasal dari beberapa instansi eksternal dalam format Excel/CSV, sistem wajib menyediakan **Wizard Import Cerdas**:
1. **Pemilihan Jenis Sumber Import**:
   - Master Wilayah & Master KBIHU
   - Data Estimasi Reguler / Lansia / Lunas Tunda
   - Data Monitoring Lapangan (Paspor, BioVisa, Alasan Tunda, Kloter)
   - Data Pelunasan BPS-BPIH
   - Data Jamaah Cadangan
   - Data Istithaah Siskohatkes
   - Data Verifikasi Dokumen & BioVisa
   - Data Penggabungan Mahram
   - Data Mutasi
2. **Pre-Processing & Auto-Cleansing**:
   - Menghapus tanda petik tunggal (`'`) pada NIK/No. Porsi dan spasi/newline berlebih (`\r\n`).
   - Normalisasi berbagai format tanggal (`DD/MM/YYYY`, `YYYY-MM-DD`, `DD\MM\YYYY`, tanggal bulan Indonesia) serta mengonversi `1900-01-01` menjadi `NULL`.
   - Normalisasi angka Rupiah (`"25.000.000,00"` → `25000000.00`, `",00"` → `0.00`).
   - Normalisasi nomor HP (`08...`, `8...`, `628...`, menghilangkan spasi/`-`, menandai nilai seperti `0`, `1`, `2`, `3`, `-` sebagai `NULL` + flag `invalid_phone`).
   - Fuzzy/alias matching nama KBIHU (`ASSALAM` → `KBIHU ASSALAM`, `AL KAUTSAR` → `KBIHU AL-KAUTSAR`; jika tertulis `WAFAT` di kolom KBIHU, otomatis dipetakan ke status jamaah `WAFAT` dan masuk log koreksi).
3. **Deteksi Konflik & Preview Sebelum Commit**:
   - Menampilkan ringkasan: *Baris Baru*, *Baris Update*, *Konflik Identitas* (misal `No. Porsi` sama tetapi Nama berbeda — indikasi Pelimpahan Porsi), dan *Baris Error* (duplikat `No. Porsi` dalam 1 file, NIK notasi ilmiah).
   - Admin dapat memilih aksi resolusi konflik sebelum data disimpan, lalu sistem otomatis menjalankan *Mitigation Rules Engine*.

### 4.8 Dashboard Analitik (Filament v3 + ApexCharts) & Pelaporan
Dashboard dibangun menggunakan **Filament Dashboard Page (`HasFiltersForm`)** sehingga filter global (**Musim Haji**, **Kecamatan**, **KBIHU**, dan **Kategori Kuota**) secara otomatis memperbarui seluruh KPI card dan chart secara *real-time*:

- **KPI Stats Overview Widget**: Total Kuota/Estimasi, Konfirmasi Berangkat, Tunda, Batal/Wafat, Cadangan, Sudah Istithaah, Sudah Lunas BPIH, Paspor & BioVisa Terima, serta Kasus Mitigasi Kritis/Tinggi aktif.
- **6 Chart Utama (ApexCharts via `leandrocfe/filament-apex-charts`)**:
  1. **Funnel / Horizontal Bar Chart — Pipeline Kesiapan Jamaah**: `Total Estimasi → Konfirmasi Berangkat → Memenuhi Istithaah → Lunas BPIH → Paspor & BioVisa Terima → Siap Berangkat`.
  2. **Stacked Bar Chart — Progres per KBIHU**: Perbandingan jamaah `Lunas`, `Belum Lunas`, dan `Kasus Mitigasi` di 6 KBIHU + Non-KBIHU.
  3. **Bar Chart — Sebaran per Wilayah**: Jumlah jamaah per Kecamatan (Gadingrejo, Purworejo, Bugul Kidul, Panggungrejo) disertai tabel rekap 34 Kelurahan.
  4. **Donut Chart — Distribusi Alasan Tunda**: Faktor Ekonomi/Finansial, Menunggu Pasangan/Mahram, Kondisi Kesehatan, Sudah Pernah Haji, dll.
  5. **Area / Line Chart — Tren Pelunasan & Verifikasi**: Progres harian/mingguan `Tgl. Lunas` dan `Tanggal Verifikasi` paspor/BioVisa.
  6. **Donut / Bar Chart — Radar Mitigasi Aktif**: Perbandingan tiket mitigasi berdasarkan level prioritas (`Kritis`, `Tinggi`, `Sedang`) dan status (`Open` vs `Resolved`).
- **Table Widget Prioritas Mitigasi**: Daftar 10 kasus mitigasi kritis terbaru langsung di dashboard dengan tombol cepat *Tindak Lanjuti* dan *Hubungi WhatsApp*.
- **Ekspor Laporan (Excel & PDF)**:
  - Rekapitulasi Per KBIHU & Per Kecamatan/Kelurahan.
  - Daftar Prioritas Mitigasi (siap cetak/bagikan ke KBIHU & KUA).
  - Daftar Jamaah Lunas, Belum Lunas, dan Tidak Memenuhi Istithaah.
  - Rekap Penggabungan Mahram & Mutasi.
  - Manifest Kloter / Rombongan / Regu.

---

## 5. Desain Database Relasional (Acuan Data Excel)

Database dirancang dalam bentuk **Normalized Relational Schema (3NF)** menggunakan **MySQL 8 / MariaDB** dengan `InnoDB` dan charset `utf8mb4_unicode_ci`. Seluruh kolom dari 10 dataset Excel dipetakan tanpa kehilangan informasi.

### 5.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    hajj_seasons ||--o{ pilgrim_enrollments : "has many"
    pilgrims ||--o{ pilgrim_enrollments : "has many"
    districts ||--o{ subdistricts : "has many"
    subdistricts ||--o{ pilgrims : "domicile"
    kbihus ||--o{ pilgrim_enrollments : "guides"
    banks ||--o{ bank_branches : "has many"
    bank_branches ||--o{ pilgrim_enrollments : "BPS account"
    delay_reasons ||--o{ pilgrim_enrollments : "reason"

    pilgrim_enrollments ||--o| pilgrim_health_records : "istithaah"
    pilgrim_enrollments ||--o| pilgrim_payments : "pelunasan BPIH"
    pilgrim_enrollments ||--o| pilgrim_documents : "paspor & biovisa"
    pilgrim_enrollments ||--o{ mitigation_cases : "has alerts"
    mitigation_cases ||--o{ mitigation_logs : "has logs"
    pilgrims ||--o{ mahram_mergers : "porsi awal"
    pilgrims ||--o{ pilgrim_mutations : "mutasi"
    users ||--o{ mitigation_cases : "assigned to"
    users ||--o{ import_batches : "uploads"
    import_batches ||--o{ import_anomalies : "logs conflicts"
```

### 5.2 Spesifikasi Tabel & Mapping Kolom Excel

#### A. Tabel Master Data

**1. `hajj_seasons` (Periode / Musim Haji)**
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `hijri_year` | `SMALLINT UNSIGNED UNIQUE` | Kolom `TAHUN` (misal `1448`) |
| `gregorian_year` | `SMALLINT UNSIGNED` | Kolom `Tahun Berangkat` / `ESTIMASI THN BRKT` (misal `2027`, `2028`) |
| `name` | `VARCHAR(100)` | Contoh: `Musim Haji 1448 H / 2027 M` |
| `default_bpih_amount` | `DECIMAL(15,2)` | Acuan `Biaya BPIH` (misal `58146279.00`) |
| `repayment_deadline` | `DATE NULL` | Batas pelunasan (untuk trigger mitigasi) |
| `passport_deadline` | `DATE NULL` | Batas pengumpulan paspor |
| `is_active` | `BOOLEAN DEFAULT 0` | Musim aktif saat ini |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**2. `districts` (Master Kecamatan)** — *Acuan Sheet 1*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `province_code` | `VARCHAR(10) DEFAULT '1300'` | Kolom `KODE PROV` |
| `province_name` | `VARCHAR(100) DEFAULT 'JAWA TIMUR'` | Kolom `PROVINSI` |
| `city_code` | `VARCHAR(10) DEFAULT '1304'` | Kolom `KODE KAB` |
| `city_name` | `VARCHAR(100) DEFAULT 'KOTA PASURUAN'` | Kolom `KABUPATEN/KOTA` |
| `name` | `VARCHAR(100) UNIQUE` | Kolom `NAMA KECAMATAN` (GADINGREJO, PURWOREJO, BUGUL KIDUL, PANGGUNGREJO) |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**3. `subdistricts` (Master Kelurahan/Desa)** — *Acuan Sheet 1 (34 Kelurahan)*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `district_id` | `BIGINT UNSIGNED FK` | Relasi ke `districts.id` |
| `name` | `VARCHAR(100)` | Kolom `NAMA KELURAHAN` / `Desa` |
| `postal_code` | `VARCHAR(10)` | Kolom `KODE POS` (misal `67135`) |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**4. `kbihus` (Master KBIHU)** — *Acuan Sheet 2*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `code` | `VARCHAR(30) UNIQUE` | Slug/kode unik (misal `ASSALAM`, `NON_KBIHU`) |
| `name` | `VARCHAR(150) UNIQUE` | Kolom `NAMA KBIHU` (`KBIHU ASSALAM`, `NON KBIHU`, dll.) |
| `aliases` | `JSON NULL` | Alias pencocokan import: `["ASSALAM", "KBIHU ASSALAM"]` |
| `pic_name` | `VARCHAR(150) NULL` | Nama penanggung jawab KBIHU |
| `pic_phone` | `VARCHAR(30) NULL` | No. WhatsApp PIC KBIHU untuk koordinasi mitigasi |
| `is_non_kbihu` | `BOOLEAN DEFAULT 0` | Penanda khusus untuk `NON KBIHU` |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**5. `banks` & `bank_branches` (Master Bank & Cabang BPS-BPIH)** — *Acuan Sheet 3, 5, 6*
- **`banks`**: `id`, `code` (`KODE BANK`: `451`, `114`, `147`, dll.), `name` (`BANK SYARIAH IND.`, `BANK MUAMALAT IND.`, `BANK JATIM`, `MEGA SYARIAH`, `BSN`).
- **`bank_branches`**: `id`, `bank_id` (FK), `user_code` (`Kode User` / `CABANG BANK` unik seperti `Z054S3`, `F047K1`, `N926S7`, `M782D4`, `L023D7`, `F419K1`, `W010MS`), `branch_name` (`KC PASURUAN SUDIRMAN`, `KCP PASURUAN BALAIKOTA`, dll.).

**6. `delay_reasons` (Master Kategori Alasan Tunda)** — *Acuan Sheet 4 (`Alasan Tunda`)*
- `id`, `name` (`Faktor Ekonomi / Finansial`, `Menunggu Pasangan / Mahram`, `Penggabungan Keluarga`, `Sudah Pernah Haji`, `Kondisi Kesehatan`, `Masih Kuliah / Bekerja`, `Wafat`, `Lainnya`), `code`.

---

#### B. Tabel Inti Jamaah & Kepersertaan Musim

**7. `pilgrims` (Data Induk Jamaah)** — *Acuan Sheet 3, 4, 6*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `no_porsi` | `VARCHAR(20) UNIQUE` | `No. Porsi` / `Kode Porsi` (Natural Key utama, indexed) |
| `no_spph` | `VARCHAR(30) NULL` | `No. Spph` |
| `nik` | `VARCHAR(20) NULL INDEX` | `No. KTP` / `NIK` (dibersihkan dari tanda petik) |
| `nik_is_valid` | `BOOLEAN DEFAULT 0` | Flag validasi 16 digit numerik untuk deteksi mitigasi |
| `full_name` | `VARCHAR(150)` | `Nama` / `NAMA JEMAAH` |
| `father_name` | `VARCHAR(150) NULL` | `Nama Ayah` / `Nama Orangtua` |
| `passport_name` | `VARCHAR(150) NULL` | `NAMA PASPOR` (nama 2–3 suku kata sesuai paspor) |
| `gender` | `ENUM('L','P') NULL` | `JK` / `Jenis Kelamin` |
| `birth_place` | `VARCHAR(100) NULL` | `Tempat Lahir` |
| `birth_date` | `DATE NULL` | `Tgl Lahir` / `Tanggal Lahir` |
| `blood_type` | `ENUM('A','B','AB','O','X') NULL` | `GOL DARAH` |
| `occupation_code` | `VARCHAR(10) NULL` | `KODE PEKERJAAN` |
| `occupation` | `VARCHAR(100) NULL` | `Pekerjaan` (dinormalisasi, misal `PNS` / `Pegawai Negeri Sipil`) |
| `education_code` | `VARCHAR(10) NULL` | `KODE PENDIDIKAN` |
| `education` | `VARCHAR(50) NULL` | `Pendidikan` (`SD`, `SLTP`, `SLTA`, `D1/D2/D3/SM`, `S1`, `S2`, `S3`) |
| `address` | `TEXT NULL` | `Alamat` |
| `rt` | `VARCHAR(10) NULL` | `RT` |
| `rw` | `VARCHAR(10) NULL` | `RW` |
| `subdistrict_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `subdistricts.id` (`Desa` / `KELURAHAN`) |
| `raw_subdistrict` | `VARCHAR(100) NULL` | Menyimpan teks asli jika di luar 34 kelurahan (misal `CILANGKAP`) |
| `district_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `districts.id` (`Kecamatan`) |
| `postal_code` | `VARCHAR(10) NULL` | `Kode Pos` |
| `city_name` | `VARCHAR(100) DEFAULT 'KOTA PASURUAN'` | `Kab / Kota` |
| `province_name` | `VARCHAR(100) DEFAULT 'JAWA TIMUR'` | `Provinsi` |
| `phone_home` | `VARCHAR(30) NULL` | `No. Tlp` |
| `phone_mobile` | `VARCHAR(30) NULL` | `No. HP` (dinormalisasi ke format `628...`) |
| `phone_is_valid` | `BOOLEAN DEFAULT 0` | Flag validasi nomor HP aktif |
| `registered_at` | `DATE NULL` | `Tgl Daftar` |
| `delegated_at` | `DATE NULL` | `TGL PELIMPAHAN` (jika porsi hasil pelimpahan) |
| `hajj_history_status` | `ENUM('BELUM','SUDAH') DEFAULT 'BELUM'` | `S. Haji` / `Status Haji` |
| `siskohat_active_status` | `VARCHAR(20) DEFAULT 'ACTIVE'` | `S. Aktif` / `STATUS JEMAAH` |
| `timestamps` & `softDeletes` | `TIMESTAMP` | `created_at`, `updated_at`, `deleted_at` |

**8. `pilgrim_enrollments` (Kepesertaan & Monitoring Jamaah per Musim)** — *Acuan Sheet 3, 4, 6*
*Dipisah dari `pilgrims` agar jika jamaah berstatus `Tunda` tahun 2027 lalu berangkat tahun 2028, riwayat tiap musim tetap tersimpan rapi.*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `hajj_season_id` | `BIGINT UNSIGNED FK` | Relasi ke `hajj_seasons.id` |
| `pilgrim_id` | `BIGINT UNSIGNED FK` | Relasi ke `pilgrims.id` (Unique pair dengan `hajj_season_id`) |
| `quota_category` | `ENUM('URUT_PORSI','LANSIA','LUNAS_TUNDA','CADANGAN')` | `Status` (`Urut Porsi`, `Lansia`/`PLANSIA`, `Lunas Tunda`) & `KATEGORI` (`CADANGAN`) |
| `estimated_departure_year` | `SMALLINT UNSIGNED NULL` | `Tahun Berangkat` / `ESTIMASI THN BRKT` |
| `embarkation_code` | `VARCHAR(10) DEFAULT 'SUB'` | `EMB` / `EMBARKASI` |
| `kbihu_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `kbihus.id` (`KBIHU`) |
| `bank_branch_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `bank_branches.id` (`Bank`, `Cabang`, `Kode User`) |
| `bank_account_no` | `VARCHAR(50) NULL` | `No. Rek` |
| `departure_status` | `ENUM('BELUM_KONFIRMASI','BERANGKAT','TUNDA','BATAL','WAFAT')` | `Status Berangkat` / `Status` |
| `delay_reason_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `delay_reasons.id` |
| `delay_reason_note` | `TEXT NULL` | `Alasan Tunda` (teks detail lapangan) |
| `kloter` | `VARCHAR(20) NULL` | `Kloter` |
| `rombongan` | `VARCHAR(20) NULL` | `Rombongan` |
| `regu` | `VARCHAR(20) NULL` | `Regu` |
| `suitcase_status` | `VARCHAR(50) NULL` | `Koper` |
| `monitoring_sheet_no` | `INTEGER NULL` | Referensi nomor urut internal monitoring (`No` 298–548) |
| `last_monitored_at` | `TIMESTAMP NULL` | `Terakhir Diupdate` |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

---

#### C. Tabel Tahapan Kesiapan (Kesehatan, Pelunasan, Dokumen & Visa)

**9. `pilgrim_health_records` (Status Istithaah Kesehatan)** — *Acuan Sheet 7 & Sheet 3*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `enrollment_id` | `BIGINT UNSIGNED UNIQUE FK` | Relasi ke `pilgrim_enrollments.id` |
| `istithaah_status` | `ENUM('BELUM_PERIKSA','MEMENUHI','MEMENUHI_DENGAN_PENDAMPINGAN','TIDAK_MEMENUHI')` | `Status Istithaah` / `Istithaah` |
| `raw_istithaah_text` | `VARCHAR(255) NULL` | Teks resmi asli dari Siskohatkes |
| `needs_companion` | `BOOLEAN DEFAULT 0` | Otomatis `1` jika `MEMENUHI_DENGAN_PENDAMPINGAN` |
| `medical_notes` | `TEXT NULL` | Catatan pendampingan / kebutuhan khusus |
| `synced_at` | `TIMESTAMP NULL` | Tanggal sinkronisasi terakhir dari Siskohatkes |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**10. `pilgrim_payments` (Pelunasan BPIH)** — *Acuan Sheet 5 & Sheet 3*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `enrollment_id` | `BIGINT UNSIGNED UNIQUE FK` | Relasi ke `pilgrim_enrollments.id` |
| `payment_status` | `ENUM('BELUM_LUNAS','LUNAS') DEFAULT 'BELUM_LUNAS'` | `Pelunasan` (`Lunas`/`Belum Lunas`), `S. Bayar` (`CICIL`/`LUNAS`), `Status` (`Sudah Melunasi`) |
| `siskohat_pay_code` | `ENUM('C','L') DEFAULT 'C'` | `STATUS BAYAR` / `Status Lunas` (`C` = Cicil, `L` = Lunas) |
| `initial_deposit` | `DECIMAL(15,2) DEFAULT 0` | `Jml Setoran` / `Setoran Awal` (`20.000.000` / `25.000.000`) |
| `bpih_cost` | `DECIMAL(15,2) NULL` | `Biaya BPIH` (`58.146.279,00`) |
| `previous_deposit` | `DECIMAL(15,2) NULL` | `Jumlah Setoran Sebelumnya` |
| `repayment_amount` | `DECIMAL(15,2) NULL` | `Jumlah Pelunasan` |
| `visa_fee` | `DECIMAL(15,2) DEFAULT 0` | `Biaya Visa` |
| `benefit_value` | `DECIMAL(15,2) NULL` | `Nilai Manfaat` |
| `paid_at` | `DATE NULL` | `Tgl. Lunas` / `Tanggal Lunas` |
| `delayed_paid_year` | `VARCHAR(20) NULL` | `Ket. Lunas Tunda` (misal `1446`, `1447`) |
| `ex_bank` | `VARCHAR(100) NULL` | `Ex Bank` |
| `is_reserve_payment` | `BOOLEAN DEFAULT 0` | `Cadangan` |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**11. `pilgrim_documents` (Paspor, BioVisa & Verifikasi Dokumen)** — *Acuan Sheet 8, Sheet 4, & Sheet 3*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `enrollment_id` | `BIGINT UNSIGNED UNIQUE FK` | Relasi ke `pilgrim_enrollments.id` |
| `passport_status` | `ENUM('BELUM','SUDAH') DEFAULT 'BELUM'` | `Paspor` (`Sudah`/`Belum`) |
| `passport_no` | `VARCHAR(30) NULL INDEX` | `Nomor Paspor` / `No. Paspor` (di-trim & uppercase) |
| `passport_expired_at` | `DATE NULL` | `Tgl Paspor Expired` |
| `passport_collected_at` | `DATE NULL` | `Tanggal Pengumpulan` |
| `passport_sent_at` | `DATE NULL` | `Tanggal Pengiriman` |
| `passport_sent_status` | `ENUM('BELUM','SUDAH') DEFAULT 'BELUM'` | `Status Terkirim` |
| `biovisa_status` | `ENUM('BELUM','SUDAH') DEFAULT 'BELUM'` | `Biovisa` |
| `biovisa_no` | `VARCHAR(50) NULL` | `No. Biovisa` |
| `biovisa_at` | `DATE NULL` | `Tanggal Biovisa` |
| `has_endorsement` | `BOOLEAN DEFAULT 0` | `Endorsement` (`Sudah`/`Belum`) |
| `has_payment_doc` | `BOOLEAN DEFAULT 0` | `Pelunasan` (checklist dokumen) |
| `has_vaccine_meningitis` | `BOOLEAN DEFAULT 0` | `Vaksin` |
| `has_vaccine_covid` | `BOOLEAN DEFAULT 0` | `Vaksinasi Covid19` |
| `has_kitas` | `BOOLEAN DEFAULT 0` | `KITAS` |
| `has_supporting_doc` | `BOOLEAN DEFAULT 0` | `Dokumen Pendukung` |
| `has_photo` | `BOOLEAN DEFAULT 0` | `Foto` |
| `doc_uploaded` | `BOOLEAN DEFAULT 0` | `Upload Dokumen` (`V`) |
| `doc_upload_note` | `VARCHAR(255) NULL` | Catatan pada `Upload Dokumen` (misal `BEDA TGL LAHIR`) |
| `verification_status` | `ENUM('BELUM_PASPOR','MENUNGGU','TERIMA','DIPERBAIKI','TOLAK')` | `Verifikasi` & `Paspor & Visa Bio` |
| `verified_at` | `DATE NULL` | `Tanggal Verifikasi` |
| `verified_by_name` | `VARCHAR(100) NULL` | `Petugas Verifikasi` (misal `EKI`, `HESTY`, `Dhimas Rais`) |
| `verification_note` | `TEXT NULL` | `Keterangan` (alasan tolak/perbaikan dari verifikator) |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

---

#### D. Tabel Penggabungan Mahram, Mutasi & Mitigasi

**12. `mahram_mergers` (Penggabungan Mahram / Pendamping Lansia)** — *Acuan Sheet 9*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `hajj_season_id` | `BIGINT UNSIGNED FK` | Musim haji terkait |
| `province_name` | `VARCHAR(100) DEFAULT 'JAWA TIMUR'` | `PROPINSI` |
| `primary_no_porsi` | `VARCHAR(20) INDEX` | `KD_PORSI_AWAL` (bisa lintas kab/kota) |
| `primary_pilgrim_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `pilgrims.id` jika berasal dari Kota Pasuruan |
| `primary_name` | `VARCHAR(150)` | `NAMA_PORSI_AWAL` |
| `primary_age` | `TINYINT UNSIGNED NULL` | `UMUR` |
| `primary_city` | `VARCHAR(100)` | `KABKOTA_PORSI_AWAL` (mendukung Kab. Malang, Kab. Pasuruan, Kab. Pacitan, dll.) |
| `primary_address` | `TEXT NULL` | `ALAMAT_PORSI_AWAL` |
| `merged_no_porsi` | `VARCHAR(20) INDEX` | `KD_PORSI_GABUNG` |
| `merged_pilgrim_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `pilgrims.id` jika terdaftar lokal |
| `merged_name` | `VARCHAR(150)` | `NAMA_PORSI_GABUNG` |
| `merged_city` | `VARCHAR(100)` | `KABKOTA_PORSI_GABUNG` |
| `merged_address` | `TEXT NULL` | `ALAMAT_PORSI_GABUNG` |
| `merged_registered_at` | `DATE NULL` | `TGL_DAFTAR` |
| `merger_type` | `ENUM('MAHRAM_SUAMI_ISTRI','MAHRAM_ORTU_ANAK','LANSIA_ANAK_KANDUNG','LAINNYA')` | `JENIS_GABUNG` |
| `letter_no` | `VARCHAR(100) NULL` | `NO_SURAT` |
| `letter_date` | `DATE NULL` | `TGL_SURAT` |
| `entered_by` | `VARCHAR(100) NULL` | `PTGS_ENTRY` |
| `proposed_at` | `DATE NULL` | `TGL_DIUSULKAN` |
| `status` | `ENUM('DIUSULKAN','DISETUJUI','DITOLAK') DEFAULT 'DIUSULKAN'` | `STATUS_DOK` |
| `approved_at` | `DATE NULL` | `TGL_DISETUJI` |
| `approved_by` | `VARCHAR(100) NULL` | `APPROVE_USER` |
| `rejected_at` | `DATE NULL` | `TGL_TOLAK` |
| `rejected_by` | `VARCHAR(100) NULL` | `TOLAK_USER` |
| `notes` | `TEXT NULL` | `KET` |
| `document_path` | `VARCHAR(255) NULL` | File `DOKUMEN` |
| `primary_photo_path` | `VARCHAR(255) NULL` | File `FOTO AWAL` |
| `merged_photo_path` | `VARCHAR(255) NULL` | File `FOTO GABUNG` |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**13. `pilgrim_mutations` (Mutasi / Pindah Domisili & Embarkasi)** — *Acuan Sheet 10*
| Kolom | Tipe Data | Keterangan / Acuan Excel |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED PK` | Auto increment |
| `hajj_season_id` | `BIGINT UNSIGNED FK` | Musim haji terkait |
| `pilgrim_id` | `BIGINT UNSIGNED NULL FK` | Relasi ke `pilgrims.id` |
| `no_porsi` | `VARCHAR(20) INDEX` | `KD Porsi` |
| `pilgrim_name` | `VARCHAR(150)` | `Nama` |
| `origin_city` | `VARCHAR(100)` | `Kab` (asal) |
| `origin_province` | `VARCHAR(100)` | `Provinsi` (asal) |
| `origin_embarkation` | `VARCHAR(10)` | `Embarkasi awal` (`SUB`) |
| `destination_city` | `VARCHAR(100)` | `Kab` (tujuan) |
| `destination_province` | `VARCHAR(100)` | `Provinsi` (tujuan) |
| `destination_embarkation` | `VARCHAR(10)` | `Tujuan Embarkasi` |
| `bank_name` | `VARCHAR(100) NULL` | `Bank` |
| `bank_branch_name` | `VARCHAR(150) NULL` | `Cabang` |
| `reason` | `VARCHAR(150)` | `Alasan` (`PINDAH DOMISILI`, dll.) |
| `input_date` | `DATE NULL` | `Tgl Input` |
| `letter_no` | `VARCHAR(100) NULL` | `No Surat` |
| `letter_date` | `DATE NULL` | `Tgl Surat` |
| `letter_file_path` | `VARCHAR(255) NULL` | Scan surat pengantar mutasi |
| `status` | `ENUM('DIAJUKAN','DIPROSES','SELESAI','DITOLAK') DEFAULT 'DIAJUKAN'` | Status proses mutasi |
| `timestamps` | `TIMESTAMP` | `created_at`, `updated_at` |

**14. `mitigation_cases` & `mitigation_logs` (Sistem Mitigasi & Tindak Lanjut)**
- **`mitigation_cases`**:
  - `id`, `enrollment_id` (FK), `rule_code` (contoh `MIT-DOK-01`, `MIT-KES-01`, `MANUAL`), `category` (`KESEHATAN`, `DOKUMEN_VISA`, `PELUNASAN`, `KUALITAS_DATA`, `LANSIA_PENDAMPINGAN`), `severity` (`CRITICAL`, `HIGH`, `MEDIUM`, `LOW`), `title`, `description`, `status` (`OPEN`, `IN_PROGRESS`, `WAITING_JAMAAH`, `RESOLVED`, `CLOSED`), `assigned_to` (FK `users.id`), `due_date`, `resolved_at`, `resolved_by` (FK `users.id`), `timestamps`.
- **`mitigation_logs`**:
  - `id`, `mitigation_case_id` (FK), `user_id` (FK), `action_type` (`CALL`, `WHATSAPP`, `VISIT`, `COORDINATION_KBIHU`, `DOCUMENT_UPLOAD`, `STATUS_CHANGE`), `notes`, `attachment_path`, `timestamps`.

**15. `import_batches` & `import_anomalies` (Rekonsiliasi & Audit Import Excel)**
- **`import_batches`**: `id`, `user_id` (FK), `hajj_season_id` (FK), `source_type` (`REGULER`, `MONITORING`, `PELUNASAN`, `CADANGAN`, `ISTITHAAH`, `VERIFIKASI_VISA`, `PENGGABUNGAN`, `MUTASI`), `file_name`, `file_path`, `total_rows`, `inserted_rows`, `updated_rows`, `anomaly_rows`, `status` (`PREVIEW`, `PROCESSING`, `COMPLETED`, `FAILED`), `timestamps`.
- **`import_anomalies`**: `id`, `import_batch_id` (FK), `row_number`, `no_porsi`, `anomaly_type` (`DUPLICATE_PORSI`, `NAME_MISMATCH_PELIMPAHAN`, `INVALID_NIK`, `INVALID_DATE`, `INVALID_PHONE`, `GENDER_MISMATCH`, `UNKNOWN_KBIHU`), `field_name`, `existing_value`, `incoming_value`, `resolution_status` (`PENDING`, `KEPT_EXISTING`, `OVERWRITTEN`, `IGNORED`), `resolved_by`, `timestamps`.

**16. `users` (Pengguna Sistem)**
- Standar Laravel `users` ditambah `role`, `kbihu_id` (nullable FK — khusus Admin KBIHU), `district_id` (nullable FK — khusus Petugas KUA Kecamatan), `phone`, `is_active`.

---

## 6. Arsitektur Teknis (Laravel Implementation Plan)

### 6.1 Tech Stack Final (Dipilih)
- **Backend Framework**: Laravel 11 / 12 (PHP 8.3+, kompatibel penuh dengan **Laragon**).
- **Database**: MySQL 8.0 / MariaDB 10.6+ (bawaan Laragon).
- **UI & Admin Panel**: **Filament v3** (TALL Stack: Tailwind CSS, Alpine.js, Laravel, Livewire 3) dengan *Resource Scoping* per role (Kemenhaj, KUA Kecamatan, Admin KBIHU, Pimpinan).
- **Dashboard Chart**: **ApexCharts** melalui plugin `leandrocfe/filament-apex-charts` (mendukung filter global dashboard, dark mode, serta ekspor gambar SVG/PNG langsung dari chart).
- **RBAC**: `spatie/laravel-permission` + `bezhanSalleh/filament-shield`.
- **Excel ETL**: `maatwebsite/excel` (PhpSpreadsheet) dengan Laravel Queue (`database` driver) untuk import file besar secara asinkron tanpa timeout.
- **Audit Trail**: `spatie/laravel-activitylog` untuk mencatat setiap perubahan status jamaah, verifikasi, dan pelunasan.
- **Export PDF**: `barryvdh/laravel-dompdf`.

### 6.2 Arsitektur Layanan Utama (Service & Filament Layer)
```text
app/
├── Filament/
│   ├── Pages/
│   │   ├── Dashboard.php                 # Dashboard dengan Global Filter (Musim, Kecamatan, KBIHU)
│   │   └── ImportReconciliationPage.php  # Wizard Import Multi-Sheet & Resolusi Konflik
│   ├── Resources/
│   │   ├── PilgrimEnrollmentResource.php # Monitoring Utama 5 Tahap + Relation Managers
│   │   ├── MitigationCaseResource.php    # Tiket Mitigasi + Modal Tindak Lanjut & WA Link
│   │   ├── MahramMergerResource.php      # Penggabungan Mahram & Pendamping Lansia
│   │   ├── PilgrimMutationResource.php   # Mutasi Domisili & Embarkasi
│   │   ├── HajjSeasonResource.php        # Master Musim Haji
│   │   ├── KbihuResource.php             # Master KBIHU & Alias
│   │   └── DistrictResource.php          # Master Kecamatan & 34 Kelurahan
│   └── Widgets/
│       ├── ReadinessStatsOverview.php    # KPI Cards
│       ├── ReadinessFunnelChart.php      # ApexCharts: Funnel Kesiapan 5 Tahap
│       ├── KbihuProgressChart.php        # ApexCharts: Stacked Bar per KBIHU
│       ├── DistrictDistributionChart.php # ApexCharts: Bar Sebaran Kecamatan
│       ├── DelayReasonChart.php          # ApexCharts: Donut Alasan Tunda
│       ├── RepaymentTrendChart.php       # ApexCharts: Area Tren Pelunasan & Verifikasi
│       ├── MitigationRadarChart.php      # ApexCharts: Donut Status & Severity Mitigasi
│       └── CriticalMitigationTable.php   # Tabel Prioritas Kasus Kritis
├── Models/
│   ├── HajjSeason.php
│   ├── Pilgrim.php
│   ├── PilgrimEnrollment.php
│   ├── PilgrimHealthRecord.php
│   ├── PilgrimPayment.php
│   ├── PilgrimDocument.php
│   ├── MahramMerger.php
│   ├── PilgrimMutation.php
│   ├── MitigationCase.php
│   └── MitigationLog.php
├── Services/
│   ├── Mitigation/
│   │   └── MitigationEngineService.php   # Evaluasi otomatis 10 aturan risiko
│   ├── Imports/
│   │   ├── DataSanitizerService.php      # Pembersihan NIK, tgl campuran, HP, Rupiah
│   │   └── ReconciliationService.php     # Deteksi konflik pelimpahan & duplikat
│   └── Dashboard/
│       └── ReadinessAnalyticsService.php # Agregasi data untuk 6 ApexCharts & KPI
└── Imports/
    ├── RegularPilgrimImport.php
    ├── MonitoringImport.php
    ├── PaymentBpihImport.php
    ├── ReservePilgrimImport.php
    ├── IstithaahImport.php
    ├── VisaVerificationImport.php
    ├── MahramMergerImport.php
    └── MutationImport.php
```

---

## 7. Kebutuhan Non-Fungsional (Non-Functional Requirements)

1. **Keamanan & Perlindungan Data Pribadi (UU PDP No. 27 Tahun 2022)**:
   - Data sensitif (`nik`, `bank_account_no`, `passport_no`, file scan KTP/paspor) hanya dapat diakses oleh role berwenang; file lampiran disimpan di `storage/app/private` dan diakses melalui *signed route* (bukan folder `public`).
   - Wajib proteksi CSRF, validasi input ketat, rate limiting login, dan kebijakan password kuat.
   - Masking sebagian NIK/No. Rekening pada tampilan tabel umum (tampil penuh hanya saat akses detail oleh role berwenang).
2. **Auditability**:
   - Setiap perubahan status keberangkatan, pelunasan, istithaah, verifikasi paspor, dan penutupan kasus mitigasi terekam otomatis (siapa, kapan, nilai lama → nilai baru).
3. **Performa & Skalabilitas**:
   - Query pencarian berdasarkan `no_porsi`, `nik`, `passport_no`, `full_name`, `district_id`, `kbihu_id`, dan status kesiapan harus merespons < 500 ms (didukung composite index pada `pilgrim_enrollments`).
   - Import Excel 1.000+ baris diproses melalui chunk reading (`WithChunkReading`) agar konsumsi RAM rendah.
4. **Usability & Responsiveness**:
   - Antarmuka responsif (*mobile-friendly*) agar petugas lapangan/KUA dan pengurus KBIHU dapat memperbarui hasil konfirmasi dan log mitigasi langsung dari ponsel.
5. **Backup & Pemulihan**:
   - Jadwal backup database harian otomatis (`spatie/laravel-backup`) serta penyimpanan arsip file Excel mentah per `import_batch`.

---

## 8. Roadmap Implementasi (Phased Delivery)

### Fase 1 — Fondasi, Master Data & Import Cleansing (Minggu 1–3)
- Setup proyek Laravel + Database Migrations + Seeders (34 Kelurahan, 4 Kecamatan, 7 KBIHU, Master Bank & Alasan Tunda).
- Implementasi Autentikasi & RBAC (5 Role).
- Modul CRUD Data Jamaah (`pilgrims` & `pilgrim_enrollments`) + detail 5 tahap kesiapan.
- Modul Import Excel + `DataSanitizerService` + Laporan Anomali untuk seluruh 8 jenis sheet operasional.

### Fase 2 — Mesin Mitigasi, Workflow & Portal KBIHU (Minggu 4–6)
- Implementasi `MitigationEngineService` (10 aturan deteksi otomatis + auto-resolve).
- Modul Manajemen Kasus Mitigasi (Assign petugas/KBIHU, log tindak lanjut, template tombol WhatsApp, upload bukti).
- Modul Penggabungan Mahram & Pendamping Lansia (dengan alur approval + upload dokumen/foto).
- Modul Mutasi / Pindah Domisili & Embarkasi.
- Scoping akses khusus untuk role **Admin KBIHU** dan **Petugas KUA Kecamatan**.

### Fase 3 — Analitik Eksekutif, Kloterisasi & Pelaporan (Minggu 7–8)
- Dashboard Eksekutif (Funnel kesiapan, grafik per wilayah/KBIHU, tren penyelesaian mitigasi).
- Manajemen Kloter, Rombongan, Regu, dan Distribusi Koper.
- Generator Laporan Excel & PDF resmi siap cetak.
- User Acceptance Testing (UAT) menggunakan data real Excel Kota Pasuruan & Go-Live.

---

## 9. Catatan Khusus Migrasi Data Awal (Dari Excel Eksisting)

Sebelum *go-live* menggunakan file Excel yang ada, perlu dilakukan langkah *data cleansing* awal berikut (yang akan dibantu langsung oleh fitur *Preview Import* di sistem):
1. **Perbaikan Duplikat `No. Porsi`**: Baris 174 pada Sheet Reguler (`N HERNAWATI`) tercatat `1300718357` (sama dengan `SRI KUSMIJATI` di baris 173), padahal di Sheet Monitoring & Istithaah nomor porsinya adalah `1300718743`.
2. **Validasi Pelimpahan Porsi**: Beberapa `No. Porsi` memiliki nama berbeda antar-sheet (misal `1300646310` `SRI MUJIATI` vs `MACHFUD`; `1300685670` `KHARISMA YUDHANANTA HUSADA` vs `WIDARTI`; `1300736263` `R. AGUNG` vs `R DIMAS`) — gunakan nama terbaru hasil pelimpahan dan simpan nama sebelumnya di catatan audit.
3. **Perbaikan NIK Rusak**: Perbaiki entri NIK notasi ilmiah (`3,58E+15` pada `1300713499`, `3.57501410762009e+15` pada `1300749516`) dan NIK berisi teks (`UMI KULSUM` pada `1300736575`) dengan merujuk pada sheet lain yang masih utuh atau KTP fisik.
4. **Standarisasi Kolom Status vs KBIHU**: Entri `WAFAT` pada kolom `KBIHU` di Sheet Cadangan (baris 118, 133, 148) dipindahkan ke kolom `departure_status = 'WAFAT'`.
