<?php

/**
 * JAGA HAJI — Sinkronisasi Database 1 Arah (Hosting Hostinger -> Lokal Laragon)
 * Menggunakan API Key (Header X-Sync-Api-Key) melalui HTTPS secara Read-Only.
 *
 * Cara pakai: klik 2x file sync-db-from-hostinger.bat di root proyek.
 */

declare(strict_types=1);

$rootDir = dirname(__DIR__);
$envSyncPath = $rootDir . DIRECTORY_SEPARATOR . '.env.sync';
$envLocalPath = $rootDir . DIRECTORY_SEPARATOR . '.env';
$syncDir = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'db-sync';

function line(string $msg = ''): void
{
    echo $msg . PHP_EOL;
}

function fail(string $msg): never
{
    fwrite(STDERR, PHP_EOL . "[GAGAL] {$msg}" . PHP_EOL);
    exit(1);
}

/**
 * @return array<string, string>
 */
function parseDotEnv(string $path): array
{
    if (! is_file($path)) {
        return [];
    }

    $vars = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $rawLine) {
        $trimmed = trim($rawLine);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $vars[$key] = $val;
    }

    return $vars;
}

function findLaragonBinary(string $pattern, string $fallback): string
{
    $matches = glob($pattern);
    if ($matches && count($matches) > 0) {
        rsort($matches);

        return $matches[0];
    }

    return $fallback;
}

/**
 * @return array{code:int, body:string, error:string}
 */
function httpGetWithKey(string $url, string $apiKey, ?string $saveToFile = null): array
{
    if (! function_exists('curl_init')) {
        fail('Ekstensi PHP cURL tidak aktif.');
    }

    $ch = curl_init($url);
    $fp = null;

    $headers = [
        'Accept: application/json, application/gzip',
        'X-Sync-Api-Key: ' . $apiKey,
        'User-Agent: JagaHaji-LocalSync/1.0',
    ];

    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 300,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    if ($saveToFile !== null) {
        $fp = fopen($saveToFile, 'wb');
        if ($fp === false) {
            fail("Tidak bisa menulis file: {$saveToFile}");
        }
        curl_setopt($ch, CURLOPT_FILE, $fp);
    } else {
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    }

    $body = curl_exec($ch);
    $error = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($fp !== null) {
        fclose($fp);
    }

    // Fallback jika bundle CA lokal Windows belum terpasang di php.ini (hanya jika error sertifikat CA lokal)
    if ($error !== '' && str_contains(strtolower($error), 'ssl certificate')) {
        line('[INFO] Mencoba ulang koneksi HTTPS (bundle CA lokal Windows tidak ditemukan)...');
        $ch = curl_init($url);
        $fp = null;
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($saveToFile !== null) {
            $fp = fopen($saveToFile, 'wb');
            curl_setopt($ch, CURLOPT_FILE, $fp);
        } else {
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        }
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($fp !== null) {
            fclose($fp);
        }
    }

    return [
        'code' => $code,
        'body' => is_string($body) ? $body : '',
        'error' => $error,
    ];
}

line('================================================================');
line('  JAGA HAJI — Tarik Database Hosting -> Lokal (1 Arah, Read-Only)');
line('================================================================');
line();

$syncEnv = parseDotEnv($envSyncPath);
if ($syncEnv === []) {
    fail("File .env.sync belum ditemukan di {$envSyncPath}. Salin dari .env.sync.example lalu isi SYNC_REMOTE_URL dan SYNC_API_KEY.");
}

$remoteUrl = rtrim($syncEnv['SYNC_REMOTE_URL'] ?? '', '/');
$apiKey = trim($syncEnv['SYNC_API_KEY'] ?? '');

if ($remoteUrl === '' || strlen($apiKey) < 32) {
    fail('SYNC_REMOTE_URL atau SYNC_API_KEY (minimal 32 karakter) di .env.sync belum lengkap.');
}

$localEnv = parseDotEnv($envLocalPath);
$dbHost = $localEnv['DB_HOST'] ?? '127.0.0.1';
$dbPort = $localEnv['DB_PORT'] ?? '3306';
$dbName = $localEnv['DB_DATABASE'] ?? '';
$dbUser = $localEnv['DB_USERNAME'] ?? 'root';
$dbPass = $localEnv['DB_PASSWORD'] ?? '';

if (! in_array(strtolower($dbHost), ['127.0.0.1', 'localhost'], true)) {
    fail("KEAMANAN: DB_HOST di .env lokal adalah '{$dbHost}', bukan localhost/127.0.0.1. Dibatalkan agar tidak menimpa database remote!");
}
if ($dbName === '') {
    fail('DB_DATABASE di .env lokal kosong.');
}

if (! is_dir($syncDir)) {
    mkdir($syncDir, 0755, true);
}

// 1. Ping & verifikasi koneksi API Key ke hosting
line("[1/5] Menghubungi server hosting: {$remoteUrl} ...");
$ping = httpGetWithKey("{$remoteUrl}/api/system/db-sync/ping", $apiKey);
if ($ping['error'] !== '') {
    fail("Gagal terhubung ke hosting: {$ping['error']}");
}
if ($ping['code'] !== 200) {
    $decoded = json_decode($ping['body'], true);
    $reason = is_array($decoded) && isset($decoded['message']) ? $decoded['message'] : substr(trim($ping['body']), 0, 200);
    fail("Server menolak permintaan (HTTP {$ping['code']}): {$reason}");
}

$meta = json_decode($ping['body'], true);
if (! is_array($meta) || empty($meta['ok'])) {
    fail('Respons ping tidak valid dari hosting.');
}

line("      OK! Sumber DB Hosting : {$meta['database']} ({$meta['tables_count']} tabel)");
line("      Data Hosting          : {$meta['pilgrims_count']} Jamaah | {$meta['enrollments_count']} Monitoring");
line("      Waktu Server Hosting  : {$meta['server_time']}");
line();

// 2. Backup pengaman database lokal sebelum ditimpa
$mysqldumpBin = findLaragonBinary('C:\\laragon\\bin\\mysql\\mysql-*\\bin\\mysqldump.exe', 'mysqldump');
$mysqlBin = findLaragonBinary('C:\\laragon\\bin\\mysql\\mysql-*\\bin\\mysql.exe', 'mysql');

$backupFile = $syncDir . DIRECTORY_SEPARATOR . 'local-before-sync-' . date('Ymd-His') . '.sql';
line('[2/5] Membuat backup pengaman database lokal saat ini...');

$authFlags = sprintf(
    '-h %s -P %s -u %s %s',
    escapeshellarg($dbHost),
    escapeshellarg($dbPort),
    escapeshellarg($dbUser),
    $dbPass !== '' ? '-p' . escapeshellarg($dbPass) : ''
);

$dumpCmd = sprintf(
    '"%s" %s --single-transaction --quick --default-character-set=utf8mb4 %s > "%s" 2>&1',
    $mysqldumpBin,
    $authFlags,
    escapeshellarg($dbName),
    $backupFile
);
exec($dumpCmd, $dumpOut, $dumpExit);
if ($dumpExit !== 0) {
    @unlink($backupFile);
    line('      [PERINGATAN] Backup lokal dilewati (database lokal mungkin masih kosong / MySQL belum siap).');
} else {
    $kb = round((int) @filesize($backupFile) / 1024, 1);
    line("      OK! Tersimpan di storage/app/db-sync/" . basename($backupFile) . " ({$kb} KB)");

    // Sisakan hanya 3 backup pengaman terakhir agar disk tetap lega
    $oldBackups = glob($syncDir . DIRECTORY_SEPARATOR . 'local-before-sync-*.sql') ?: [];
    rsort($oldBackups);
    foreach (array_slice($oldBackups, 3) as $stale) {
        @unlink($stale);
    }
}
line();

// 3. Unduh dump terkompresi (.sql.gz) dari hosting
$gzFile = $syncDir . DIRECTORY_SEPARATOR . 'remote-dump-' . date('Ymd-His') . '.sql.gz';
$sqlFile = $syncDir . DIRECTORY_SEPARATOR . 'remote-dump-' . date('Ymd-His') . '.sql';

line('[3/5] Mengunduh salinan database terbaru dari hosting (gzip)...');
$download = httpGetWithKey("{$remoteUrl}/api/system/db-sync/dump", $apiKey, $gzFile);
if ($download['error'] !== '' || $download['code'] !== 200) {
    $errPreview = is_file($gzFile) ? substr((string) @file_get_contents($gzFile), 0, 250) : $download['error'];
    @unlink($gzFile);
    fail("Unduh dump gagal (HTTP {$download['code']}): {$errPreview}");
}

$gzSizeKb = round((int) @filesize($gzFile) / 1024, 1);
line("      OK! Berhasil diunduh ({$gzSizeKb} KB terkompresi). Mengekstrak...");

$gz = @gzopen($gzFile, 'rb');
if ($gz === false) {
    @unlink($gzFile);
    fail('File unduhan bukan gzip yang valid.');
}
$out = fopen($sqlFile, 'wb');
if ($out === false) {
    gzclose($gz);
    @unlink($gzFile);
    fail('Gagal membuat file SQL sementara.');
}

while (! gzeof($gz)) {
    $chunk = gzread($gz, 65536);
    if ($chunk === false) {
        break;
    }
    // Normalisasi collation khusus MariaDB 11 agar 100% cocok dengan MySQL 8 Laragon
    $chunk = str_replace(
        ['utf8mb4_uca1400_ai_ci', 'utf8mb4_uca1400_as_cs'],
        ['utf8mb4_unicode_ci', 'utf8mb4_unicode_ci'],
        $chunk
    );
    fwrite($out, $chunk);
}
gzclose($gz);
fclose($out);
@unlink($gzFile);

$sqlSizeKb = round((int) @filesize($sqlFile) / 1024, 1);
line("      OK! File SQL siap di-import ({$sqlSizeKb} KB).");
line();

// 4. Import ke database MySQL Laragon lokal
line("[4/5] Meng-import data hosting ke MySQL lokal ({$dbName})...");
$importCmd = sprintf(
    '"%s" %s --default-character-set=utf8mb4 %s < "%s" 2>&1',
    $mysqlBin,
    $authFlags,
    escapeshellarg($dbName),
    $sqlFile
);
$importOut = [];
exec($importCmd, $importOut, $importExit);
@unlink($sqlFile);

if ($importExit !== 0) {
    fail("Import ke MySQL lokal gagal:\n" . implode("\n", $importOut) . "\nBackup lokal sebelum sync masih aman di: {$backupFile}");
}
line('      OK! Import ke MySQL lokal berhasil.');
line();

// 5. Jalankan migrasi lokal (bila ada migrasi baru yang belum di-push ke hosting) & bersihkan cache
line('[5/5] Menjalankan migrasi lokal & menyegarkan cache...');
$phpBin = PHP_BINARY;
$artisan = $rootDir . DIRECTORY_SEPARATOR . 'artisan';

foreach (['migrate --force', 'config:clear', 'view:clear'] as $cmd) {
    $cmdOut = [];
    exec(sprintf('"%s" "%s" %s 2>&1', $phpBin, $artisan, $cmd), $cmdOut, $exitCode);
    if ($exitCode !== 0) {
        line("      [PERINGATAN] artisan {$cmd}: " . trim(implode(' ', $cmdOut)));
    }
}

// Verifikasi cepat jumlah data lokal setelah sync
try {
    $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $localPilgrims = (int) $pdo->query('SELECT COUNT(*) FROM pilgrims')->fetchColumn();
    $localEnrollments = (int) $pdo->query('SELECT COUNT(*) FROM pilgrim_enrollments')->fetchColumn();
} catch (Throwable) {
    $localPilgrims = -1;
    $localEnrollments = -1;
}

line();
line('================================================================');
line('  [SUKSES] DATABASE LOKAL SUDAH SINKRON DENGAN HOSTING!');
if ($localPilgrims >= 0) {
    line("  Data Lokal Sekarang : {$localPilgrims} Jamaah | {$localEnrollments} Monitoring");
}
line('  Data di hosting TIDAK tersentuh (100% read-only).');
line('================================================================');
