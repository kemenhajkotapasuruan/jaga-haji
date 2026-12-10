# Panduan Pemasangan & Auto-Deploy JAGA HAJI ke Hostinger hPanel

Panduan ini menyiapkan sinkronisasi otomatis: **setiap kali Anda mengubah script di lokal lalu `git push` (atau klik ganda `push-update.bat`), server Hostinger `kemenhajkotapasuruan.id` otomatis terupdate tanpa menimpa `.env` maupun database live.**

---

## Langkah 1 — Buat Repository Private di GitHub (Sekali Saja)
1. Buka https://github.com/new → buat repository baru bernama `jaga-haji-pasuruan` dengan visibilitas **Private** (jangan centang *Add README*).
2. Salin URL repository, misal: `https://github.com/kemenhajkotapasuruan/jaga-haji.git`.
3. Di PowerShell folder proyek `c:\laragon\www\mitigasi`, jalankan:
   ```powershell
   git init
   git branch -M main
   git add .
   git commit -m "Initial deploy JAGA HAJI"
   git remote add origin https://github.com/kemenhajkotapasuruan/jaga-haji.git
   git push -u origin main
   ```

---

## Langkah 2 — Siapkan Database & SSH di Hostinger hPanel (Sekali Saja)
1. **Pastikan versi PHP:** hPanel → **Tingkat Lanjut (Advanced) → Konfigurasi PHP** → pilih **PHP 8.1** atau **PHP 8.2**, pastikan ekstensi `intl`, `mbstring`, `pdo_mysql`, `zip`, `gd`, `fileinfo`, `bcmath` aktif.
2. **Buat Database MySQL:** hPanel → **Database → Manajemen** → buat database & user baru → catat **Nama DB, Username, Password**.
3. **Import Database dari Laragon:** ekspor DB `mitigasi` dari Laragon (`mitigasi.sql`), lalu import ke database baru tersebut lewat **phpMyAdmin** di hPanel.
4. **Aktifkan SSH:** hPanel → **Tingkat Lanjut (Advanced) → Akses SSH** → klik **Aktifkan (Enable)** → catat:
   - **IP / Host SSH** (cth. `145.xxx.xxx.xxx`)
   - **Port SSH** (`65002`)
   - **Username SSH** (cth. `u123456789`)
   - **Password SSH**

---

## Langkah 3 — Clone Pertama Kali di Folder `public_html/jaga-haji` (Sekali Saja)
Buka **Terminal / SSH** di hPanel (ikon `>_` pada File Manager) lalu jalankan:
```bash
cd ~/domains/kemenhajkotapasuruan.id/public_html/jaga-haji
rm -f default.php
git clone https://github.com/kemenhajkotapasuruan/jaga-haji.git .
```
*(Jika diminta password saat `git clone` repo private, gunakan **GitHub Personal Access Token (PAT)** atau atur Deploy Key SSH).*

Lalu salin `.env.hostinger.example` menjadi `.env`, isi kredensial DB hPanel, dan pasang vendor pertama kali:
```bash
cp .env.hostinger.example .env
nano .env
composer install --no-dev --optimize-autoloader
php artisan storage:link
php artisan icons:cache
php artisan filament:cache-components
php artisan config:cache
php artisan view:cache
```
> **Catatan URL:** Jika dipasang sebagai subfolder (`https://kemenhajkotapasuruan.id/jaga-haji`), pastikan `APP_URL=https://kemenhajkotapasuruan.id/jaga-haji`. Jika dipasang di subdomain (`https://jaga-haji.kemenhajkotapasuruan.id`), arahkan Document Root subdomain ke folder `jaga-haji` dan isi `APP_URL=https://jaga-haji.kemenhajkotapasuruan.id`.

---

## Langkah 4 — Aktifkan Auto-Deploy di GitHub Secrets (Sekali Saja)
Buka repository GitHub Anda → **Settings → Secrets and variables → Actions → New repository secret**, lalu tambahkan 5 secret berikut:

| Nama Secret | Isi Contoh |
|---|---|
| `HOSTINGER_SSH_HOST` | IP SSH dari hPanel (cth. `145.xxx.xxx.xxx`) |
| `HOSTINGER_SSH_USER` | Username SSH hPanel (cth. `u123456789`) |
| `HOSTINGER_SSH_PASS` | Password SSH hPanel |
| `HOSTINGER_SSH_PORT` | `65002` |
| `HOSTINGER_APP_PATH` | `/home/u123456789/domains/kemenhajkotapasuruan.id/public_html/jaga-haji` |

*(File workflow `.github/workflows/deploy-hostinger.yml` sudah siap otomatis di repository).*

---

## Langkah 5 — Pasang Cron Job untuk Antrean Anti-Ban WhatsApp (Sekali Saja)
Di hPanel → **Tingkat Lanjut (Advanced) → Cron Jobs** → pilih tipe **Custom**, jadwal `* * * * *` (setiap menit), perintah:
```bash
/usr/bin/php /home/u123456789/domains/kemenhajkotapasuruan.id/public_html/jaga-haji/artisan schedule:run >> /dev/null 2>&1
```

---

## Cara Update Script Sehari-hari (Cukup 1 Klik!)
Setelah Langkah 1–4 selesai, setiap kali Anda mengubah script di komputer lokal:
1. Klik ganda **`push-update.bat`** di folder `c:\laragon\www\mitigasi` *(atau jalankan `git add . ; git commit -m "pesan" ; git push origin main`)*.
2. **GitHub Actions** langsung masuk ke Hostinger lewat SSH, menarik perubahan terbaru (`git pull`), menjalankan `migrate --force` bila ada tabel baru, dan menyegarkan cache — **selesai otomatis dalam ±25 detik!**

