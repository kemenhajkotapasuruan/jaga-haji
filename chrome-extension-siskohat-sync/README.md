# Ekstensi Chrome: SISKOHAT → Mitigasi Sync

Otomatisasi 1-klik untuk mengambil data **Pelunasan**, **Monitoring Dokumen**, **Istithaah**, **Mutasi** (Antar Provinsi & Antar Kab/Kota Keluar/Masuk), dan **Penggabungan** dari SISKOHAT Gen.2 (`https://10.100.88.48/SISKOHAT/WndMenu.zul`) lalu langsung meng-import ke **JAGA HAJI** (`https://jaga-haji.kemenhajkotapasuruan.id/admin`).

## Persiapan di Server `jaga-haji.kemenhajkotapasuruan.id` (Sekali Saja)

1. Deploy update kode terbaru ke Hostinger (klik ganda `push-update.bat`).
2. Tambahkan 3 baris berikut ke file `.env` di server Hostinger (hPanel):
   ```dotenv
   SISKOHAT_SYNC_ENABLED=true
   SISKOHAT_SYNC_ALLOW_REMOTE=true
   SISKOHAT_SYNC_TOKEN=ISI_TOKEN_ACAK_MINIMAL_32_KARAKTER
   ```
3. Jalankan `php artisan config:clear` (atau `php artisan config:cache`) di server.

## Cara Memasang di Google Chrome

1. Buka Google Chrome, ketik di address bar: `chrome://extensions`
2. Aktifkan **Developer mode** (tombol switch di pojok kanan atas).
3. Klik tombol **Load unpacked** (Muat yang belum dibuka), pilih folder:
   `C:\laragon\www\mitigasi\chrome-extension-siskohat-sync`
   *(Jika sudah terpasang sebelumnya, cukup klik tombol **↻ Reload** pada kartu ekstensi).*
4. Klik ikon ekstensi di toolbar Chrome → pastikan URL mengarah ke `https://jaga-haji.kemenhajkotapasuruan.id` → masukkan **Token API** yang sama dengan `SISKOHAT_SYNC_TOKEN` di `.env` server → klik **Simpan Pengaturan** → **Tes Koneksi**.

## Cara Menggunakan

1. Pastikan **Laragon** aktif (`http://localhost/mitigasi/admin` bisa dibuka).
2. Login ke **SISKOHAT Gen.2** seperti biasa di Chrome (`https://10.100.88.48/SISKOHAT/WndMenu.zul`).
3. Di pojok kanan bawah layar SISKOHAT akan muncul tombol hijau **⚡ Sync Mitigasi**.
4. Klik tombol tersebut untuk membuka panel:
   - **⚡ Sync Semua Terpilih**: otomatis membuka semua menu yang dicentang secara berurutan, mengisi filter standar, menarik data (termasuk auto-loop dropdown Istithaah), meng-import ke Mitigasi, lalu menjalankan **Radar Mitigasi** di akhir.
   - **📄 Sync Halaman Ini**: langsung tarik & import halaman SISKOHAT yang sedang dibuka saat ini.
   - **👁️ Simulasi**: uji import (preview anomali) tanpa mengubah database utama.

## Pengaturan Penting (Klik Ikon Ekstensi di Toolbar Chrome)

- **Tahun Hijriah**: default `1448`.
- **Tahap Pelunasan**: isi `1` (Tahap 1 saja) atau `1,2` (otomatis tarik Tahap 1 lalu Tahap 2).
- **Mode Ambil Data**:
  - *Otomatis (Utamakan Export XLS, fallback Tabel)*: menangkap file `.xls` asli dari tombol Export SISKOHAT tanpa memenuhi folder Downloads; jika halaman tidak punya tombol Export (seperti Istithaah), otomatis membaca tabel + seluruh halamannya (auto-pagination).
  - *Baca Tabel Langsung*: membaca langsung tabel di layar SISKOHAT (auto-pagination).
- **Mode Tarik Istithaah**:
  - *Otomatis Loop Semua Pilihan Dropdown* (default): otomatis mengecek seluruh pilihan di dropdown `Cadangan` dan `Istithaah`, menarik semuanya, lalu menggabungkan berdasarkan `Kode Porsi`.
