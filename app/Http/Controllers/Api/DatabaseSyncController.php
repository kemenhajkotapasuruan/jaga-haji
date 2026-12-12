<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseSyncController extends Controller
{
    public function ping(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        $pdo = DB::connection()->getPdo();
        $tables = $this->listBaseTables($pdo);

        return response()->json([
            'ok' => true,
            'app' => config('app.name'),
            'database' => config('database.connections.' . config('database.default') . '.database'),
            'tables_count' => count($tables),
            'pilgrims_count' => $this->safeCount('pilgrims'),
            'enrollments_count' => $this->safeCount('pilgrim_enrollments'),
            'server_time' => now()->format('Y-m-d H:i:s T'),
        ]);
    }

    public function dump(Request $request): BinaryFileResponse|JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        if (! function_exists('gzopen')) {
            return response()->json(['message' => 'Ekstensi PHP zlib tidak tersedia di server.'], 500);
        }

        @set_time_limit(300);

        $syncDir = storage_path('app/db-sync');
        if (! is_dir($syncDir)) {
            @mkdir($syncDir, 0755, true);
        }

        $filename = 'jaga-haji-sync-' . now()->format('Ymd-His') . '.sql.gz';
        $tmpPath = $syncDir . DIRECTORY_SEPARATOR . uniqid('dump_', true) . '.sql.gz';

        $gz = @gzopen($tmpPath, 'wb6');
        if ($gz === false) {
            return response()->json(['message' => 'Gagal membuat file sementara backup di storage/app/db-sync.'], 500);
        }

        try {
            $pdo = DB::connection()->getPdo();
            $dbName = (string) config('database.connections.' . config('database.default') . '.database');
            $tables = $this->listBaseTables($pdo);

            $header = implode("\n", [
                '-- JAGA HAJI Read-Only Database Sync Dump',
                '-- Generated: ' . now()->format('Y-m-d H:i:s T'),
                '-- Source DB: ' . $dbName,
                '-- Tables: ' . count($tables),
                '',
                'SET NAMES utf8mb4;',
                'SET TIME_ZONE = "+07:00";',
                'SET FOREIGN_KEY_CHECKS = 0;',
                "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';",
                '',
            ]);
            gzwrite($gz, $header);

            foreach ($tables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_NUM);
                if (! $createRow || ! isset($createRow[1])) {
                    continue;
                }

                gzwrite($gz, "\n-- --------------------------------------------------------\n");
                gzwrite($gz, "-- Table structure for {$quotedTable}\n");
                gzwrite($gz, "-- --------------------------------------------------------\n");
                gzwrite($gz, "DROP TABLE IF EXISTS {$quotedTable};\n");
                gzwrite($gz, $createRow[1] . ";\n\n");

                $stmt = $pdo->query("SELECT * FROM {$quotedTable}");
                if (! $stmt) {
                    continue;
                }

                $columnsSql = null;
                $batch = [];
                $batchSize = 150;

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if ($columnsSql === null) {
                        $columnsSql = implode(', ', array_map(fn ($col) => $this->quoteIdentifier((string) $col), array_keys($row)));
                    }

                    $vals = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $vals[] = 'NULL';
                        } elseif (is_bool($value)) {
                            $vals[] = $value ? '1' : '0';
                        } else {
                            $vals[] = $pdo->quote((string) $value);
                        }
                    }

                    $batch[] = '(' . implode(', ', $vals) . ')';

                    if (count($batch) >= $batchSize) {
                        gzwrite($gz, "INSERT INTO {$quotedTable} ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    gzwrite($gz, "INSERT INTO {$quotedTable} ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }

                $stmt->closeCursor();
            }

            gzwrite($gz, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
            gzclose($gz);

            Log::info('DB Sync: dump berhasil dibuat dan dikirim.', [
                'ip' => $request->ip(),
                'tables' => count($tables),
                'bytes_gz' => @filesize($tmpPath),
            ]);

            return response()
                ->download($tmpPath, $filename, [
                    'Content-Type' => 'application/gzip',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                ])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if (is_resource($gz)) {
                @gzclose($gz);
            }
            @unlink($tmpPath);

            Log::error('DB Sync: gagal membuat dump.', [
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal mengekspor database: ' . $e->getMessage(),
            ], 500);
        }
    }

    protected function authorizeSync(Request $request): ?JsonResponse
    {
        $enabled = (bool) config('services.db_sync.enabled', false);
        $expectedKey = trim((string) config('services.db_sync.api_key', ''));

        if (! $enabled || strlen($expectedKey) < 32) {
            return response()->json(['message' => 'Fitur sinkronisasi database tidak aktif.'], 404);
        }

        $isHttps = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https'
            || str_contains((string) $request->header('CF-Visitor'), '"https"');

        if (app()->environment('production') && ! $isHttps) {
            Log::warning('DB Sync ditolak: request non-HTTPS di production.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Koneksi wajib menggunakan HTTPS.'], 403);
        }

        $providedKey = trim((string) $request->header('X-Sync-Api-Key', ''));
        if ($providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            Log::warning('DB Sync ditolak: API Key tidak valid.', ['ip' => $request->ip()]);

            return response()->json(['message' => 'API Key tidak valid.'], 401);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function listBaseTables(PDO $pdo): array
    {
        $rows = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);

        return array_values(array_map(fn ($r) => (string) $r[0], $rows));
    }

    protected function quoteIdentifier(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    protected function safeCount(string $table): ?int
    {
        try {
            return DB::table($table)->count();
        } catch (\Throwable) {
            return null;
        }
    }
}
