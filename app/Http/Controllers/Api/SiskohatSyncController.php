<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HajjSeason;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\Imports\ExcelImportRunnerService;
use App\Services\Mitigation\MitigationEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SiskohatSyncController extends Controller
{
    public const TRACKED_SOURCES = [
        'PELUNASAN',
        'VERIFIKASI_VISA',
        'ISTITHAAH',
        'MUTASI',
        'PENGGABUNGAN',
    ];

    public function status(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        $activeSeason = HajjSeason::active();
        $seasons = HajjSeason::orderByDesc('hijri_year')
            ->get(['id', 'name', 'hijri_year', 'gregorian_year', 'is_active']);

        $latestBatches = [];
        foreach (self::TRACKED_SOURCES as $sourceType) {
            $batch = ImportBatch::query()
                ->when($activeSeason, fn ($q) => $q->where('hajj_season_id', $activeSeason->id))
                ->where('source_type', $sourceType)
                ->whereIn('status', ['COMPLETED', 'PREVIEW', 'FAILED'])
                ->latest('id')
                ->first();

            $latestBatches[$sourceType] = $batch ? $this->formatBatch($batch) : null;
        }

        return response()->json([
            'ok' => true,
            'app' => config('app.name'),
            'active_season' => $activeSeason ? [
                'id' => $activeSeason->id,
                'name' => $activeSeason->name,
                'hijri_year' => $activeSeason->hijri_year,
                'gregorian_year' => $activeSeason->gregorian_year,
            ] : null,
            'seasons' => $seasons,
            'source_types' => ExcelImportRunnerService::SOURCE_TYPES,
            'latest_batches' => $latestBatches,
            'admin_import_batches_url' => url('/admin/import-batches'),
            'server_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function importRows(Request $request, ExcelImportRunnerService $runner): JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'source_type' => ['required', 'string', Rule::in(array_keys(ExcelImportRunnerService::SOURCE_TYPES))],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*' => ['required', 'array'],
            'hajj_season_id' => ['nullable', 'integer', 'exists:hajj_seasons,id'],
            'file_name' => ['nullable', 'string', 'max:200'],
            'sheet_name' => ['nullable', 'string', 'max:120'],
            'dry_run' => ['nullable', 'boolean'],
            'overwrite_identity' => ['nullable', 'boolean'],
            'run_mitigation' => ['nullable', 'boolean'],
        ]);

        $seasonId = (int) ($validated['hajj_season_id'] ?? HajjSeason::active()?->id);
        if (! $seasonId) {
            return response()->json(['ok' => false, 'message' => 'Musim haji aktif belum diatur di aplikasi Mitigasi.'], 422);
        }

        $sourceType = $validated['source_type'];
        $sheetName = $validated['sheet_name'] ?? null;
        $fileName = $validated['file_name'] ?? ('SISKOHAT_LIVE_' . $sourceType . '_' . now()->format('Ymd_His'));
        $dryRun = (bool) ($validated['dry_run'] ?? false);
        $overwriteIdentity = (bool) ($validated['overwrite_identity'] ?? false);
        $runMitigation = array_key_exists('run_mitigation', $validated) ? (bool) $validated['run_mitigation'] : true;

        try {
            $batch = $runner->runRows(
                rows: $validated['rows'],
                sourceType: $sourceType,
                originalFileName: $fileName,
                hajjSeasonId: $seasonId,
                userId: $this->resolveSyncUserId(),
                overwriteIdentity: $overwriteIdentity,
                dryRun: $dryRun,
                runMitigationAfter: $runMitigation,
                sheetName: $sheetName,
            );

            return response()->json([
                'ok' => true,
                'mode' => $dryRun ? 'PREVIEW' : 'COMMIT',
                'batch' => $this->formatBatch($batch),
            ]);
        } catch (\Throwable $e) {
            Log::error('SISKOHAT Sync (rows) gagal.', [
                'source_type' => $sourceType,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal memproses data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function importFile(Request $request, ExcelImportRunnerService $runner): JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'source_type' => ['required', 'string', Rule::in(array_keys(ExcelImportRunnerService::SOURCE_TYPES))],
            'file' => ['required', 'file', 'max:20480'],
            'hajj_season_id' => ['nullable', 'integer', 'exists:hajj_seasons,id'],
            'sheet_name' => ['nullable', 'string', 'max:120'],
            'dry_run' => ['nullable', 'boolean'],
            'overwrite_identity' => ['nullable', 'boolean'],
            'run_mitigation' => ['nullable', 'boolean'],
        ]);

        $seasonId = (int) ($validated['hajj_season_id'] ?? HajjSeason::active()?->id);
        if (! $seasonId) {
            return response()->json(['ok' => false, 'message' => 'Musim haji aktif belum diatur di aplikasi Mitigasi.'], 422);
        }

        $uploaded = $request->file('file');
        $originalName = $uploaded->getClientOriginalName() ?: ('SISKOHAT_' . $validated['source_type'] . '.xls');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: $uploaded->guessExtension() ?: 'xls');

        if (! in_array($ext, ['xls', 'xlsx', 'csv', 'html', 'htm', 'xml'], true)) {
            return response()->json([
                'ok' => false,
                'message' => "Format file tidak didukung (.{$ext}). Gunakan .xls, .xlsx, atau .csv.",
            ], 422);
        }

        $safeBase = preg_replace('/[^A-Za-z0-9._ -]+/', '_', pathinfo($originalName, PATHINFO_FILENAME)) ?: $validated['source_type'];
        $storedRelative = $uploaded->storeAs(
            'imports/siskohat-sync',
            now()->format('Ymd_His') . '_' . $safeBase . '.' . $ext,
            'local'
        );
        $absolutePath = Storage::disk('local')->path($storedRelative);

        $dryRun = filter_var($request->input('dry_run', false), FILTER_VALIDATE_BOOLEAN);
        $overwriteIdentity = filter_var($request->input('overwrite_identity', false), FILTER_VALIDATE_BOOLEAN);
        $runMitigation = $request->has('run_mitigation')
            ? filter_var($request->input('run_mitigation'), FILTER_VALIDATE_BOOLEAN)
            : true;
        $sheetContext = $validated['sheet_name'] ?? null;

        try {
            $batchFileName = $sheetContext ? ($sheetContext . ' - ' . $originalName) : $originalName;

            $batches = $runner->runWorkbook(
                absoluteFilePath: $absolutePath,
                originalFileName: $batchFileName,
                hajjSeasonId: $seasonId,
                sheetMappings: [[
                    'sheet_index' => 0,
                    'source_type' => $validated['source_type'],
                ]],
                userId: $this->resolveSyncUserId(),
                overwriteIdentity: $overwriteIdentity,
                dryRun: $dryRun,
                runMitigationAfter: $runMitigation,
            );

            $batch = $batches[0] ?? null;

            return response()->json([
                'ok' => true,
                'mode' => $dryRun ? 'PREVIEW' : 'COMMIT',
                'batch' => $batch ? $this->formatBatch($batch) : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('SISKOHAT Sync (file) gagal.', [
                'source_type' => $validated['source_type'],
                'file' => $originalName,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal memproses file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function runMitigation(Request $request, MitigationEngineService $engine): JsonResponse
    {
        if ($denied = $this->authorizeSync($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'hajj_season_id' => ['nullable', 'integer', 'exists:hajj_seasons,id'],
        ]);

        $seasonId = (int) ($validated['hajj_season_id'] ?? HajjSeason::active()?->id);
        if (! $seasonId) {
            return response()->json(['ok' => false, 'message' => 'Musim haji aktif tidak ditemukan.'], 422);
        }

        $engine->evaluateSeason($seasonId);

        return response()->json([
            'ok' => true,
            'hajj_season_id' => $seasonId,
            'message' => 'Radar Mitigasi berhasil diperbarui.',
        ]);
    }

    protected function authorizeSync(Request $request): ?JsonResponse
    {
        if (! (bool) config('services.siskohat_sync.enabled', true)) {
            return response()->json(['ok' => false, 'message' => 'Fitur SISKOHAT Sync tidak aktif.'], 404);
        }

        $allowRemote = (bool) config('services.siskohat_sync.allow_remote', false);
        $ip = (string) $request->ip();
        $isLocal = in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);

        if (! $allowRemote && ! $isLocal) {
            return response()->json([
                'ok' => false,
                'message' => 'Endpoint SISKOHAT Sync hanya diizinkan dari localhost. Aktifkan SISKOHAT_SYNC_ALLOW_REMOTE=true di .env server.',
            ], 403);
        }

        $isHttps = $request->isSecure()
            || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https'
            || str_contains((string) $request->header('CF-Visitor'), '"https"');

        if (! $isLocal && app()->environment('production') && ! $isHttps) {
            return response()->json(['ok' => false, 'message' => 'Koneksi sinkronisasi production wajib menggunakan HTTPS.'], 403);
        }

        $expectedToken = trim((string) config('services.siskohat_sync.token', ''));
        $providedToken = trim((string) $request->header('X-Siskohat-Sync-Token', ''));

        if (! $isLocal || ! app()->environment(['local', 'testing'])) {
            if (strlen($expectedToken) < 24) {
                return response()->json([
                    'ok' => false,
                    'message' => 'SISKOHAT_SYNC_TOKEN (minimal 24 karakter) wajib diatur di .env server.',
                ], 403);
            }
        }

        if ($expectedToken !== '') {
            if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
                return response()->json(['ok' => false, 'message' => 'Token sinkronisasi tidak valid. Isi Token API di popup ekstensi.'], 401);
            }
        }

        return null;
    }

    protected function resolveSyncUserId(): ?int
    {
        return User::whereIn('role', ['super_admin', 'operator_phu'])
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")
            ->value('id') ?? User::value('id');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatBatch(ImportBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'source_type' => $batch->source_type,
            'file_name' => $batch->file_name,
            'total_rows' => (int) $batch->total_rows,
            'inserted_rows' => (int) $batch->inserted_rows,
            'updated_rows' => (int) $batch->updated_rows,
            'anomaly_rows' => (int) $batch->anomaly_rows,
            'status' => $batch->status,
            'created_at' => $batch->created_at?->format('Y-m-d H:i:s'),
            'view_url' => url("/admin/import-batches/{$batch->id}"),
        ];
    }
}
