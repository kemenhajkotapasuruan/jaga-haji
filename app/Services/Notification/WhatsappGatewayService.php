<?php

namespace App\Services\Notification;

use App\Models\HajjSeason;
use App\Models\MahramMerger;
use App\Models\Pilgrim;
use App\Models\PilgrimEnrollment;
use App\Models\WhatsappBroadcastLog;
use App\Models\WhatsappSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class WhatsappGatewayService
{
    public const MAX_CONSECUTIVE_FAILURES = 3;

    /** @var array<int, array{pilgrim: ?Pilgrim, enrollment: ?PilgrimEnrollment, has_passport: bool, phone: ?string}> */
    protected static array $mergerContextCache = [];

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return $phone;
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (! str_starts_with($digits, '62') && str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Proses sintaks spintax {pilihan A|pilihan B|pilihan C} secara acak
     * tanpa mengganggu placeholder tunggal seperti {nama} atau {no_porsi}.
     */
    public function parseSpintax(string $text): string
    {
        $guard = 0;
        while ($guard < 10 && preg_match('/\{([^{}]*\|[^{}]*)\}/', $text)) {
            $text = (string) preg_replace_callback('/\{([^{}]*\|[^{}]*)\}/', function (array $matches): string {
                $options = explode('|', $matches[1]);

                return $options[array_rand($options)];
            }, $text);
            $guard++;
        }

        return $text;
    }

    /**
     * Render template pesan dengan personalisasi variabel jamaah, spintax acak,
     * serta footer interaksi 2 arah (simpan kontak & balas singkat) opsional.
     *
     * @param  array<string, string>  $variables
     */
    public function renderTemplate(string $template, array $variables, bool $appendOptInFooter = false): string
    {
        $rendered = str_replace(
            array_keys($variables),
            array_values($variables),
            $template
        );

        if ($appendOptInFooter) {
            $lower = strtolower($rendered);
            if (! str_contains($lower, 'simpan nomor') && ! str_contains($lower, 'balas')) {
                $rendered .= "\n\n_{Mohon simpan nomor resmi Kemenhaj Kota Pasuruan ini agar informasi haji lancar diterima|Silakan simpan nomor resmi Kemenhaj Kota Pasuruan ini di kontak HP Anda}. {Balas *SUDAH* jika berkas telah lengkap, atau *TANYA* bila ada kendala|Silakan balas pesan ini jika membutuhkan bantuan petugas}._";
            }
        }

        return trim($this->parseSpintax($rendered));
    }

    public function isWithinWorkingHours(?WhatsappSetting $setting = null, ?Carbon $at = null): bool
    {
        $setting ??= WhatsappSetting::current();
        if (! $setting->working_hours_only) {
            return true;
        }

        $now = ($at ?? now())->copy();
        $start = $this->parseHourMinute($setting->working_hour_start ?: '08:00', $now);
        $end = $this->parseHourMinute($setting->working_hour_end ?: '16:00', $now);

        if ($end->lte($start)) {
            return true;
        }

        return $now->betweenIncluded($start, $end);
    }

    public function adjustToWorkingWindow(Carbon $time, WhatsappSetting $setting): Carbon
    {
        if (! $setting->working_hours_only) {
            return $time->copy();
        }

        $cursor = $time->copy();
        $start = $this->parseHourMinute($setting->working_hour_start ?: '08:00', $cursor);
        $end = $this->parseHourMinute($setting->working_hour_end ?: '16:00', $cursor);

        if ($end->lte($start)) {
            return $cursor;
        }

        if ($cursor->lt($start)) {
            return $start;
        }

        if ($cursor->gt($end)) {
            return $start->copy()->addDay();
        }

        return $cursor;
    }

    protected function parseHourMinute(string $hhmm, Carbon $referenceDate): Carbon
    {
        [$h, $m] = array_pad(explode(':', trim($hhmm)), 2, 0);

        return $referenceDate->copy()->setTime((int) $h, (int) $m, 0);
    }

    public function getDailySentCount(): int
    {
        return WhatsappBroadcastLog::whereDate('sent_at', today())
            ->whereIn('status', ['SENT', 'SIMULATED'])
            ->where('category', '!=', 'TEST_GATEWAY')
            ->count();
    }

    public function getQueuedCount(): int
    {
        return WhatsappBroadcastLog::whereIn('status', ['QUEUED', 'SENDING'])->count();
    }

    /**
     * Kirim satu pesan instan (dipakai untuk Uji Kirim Tes atau pengiriman manual tunggal).
     */
    public function sendMessage(
        string $phone,
        string $recipientName,
        string $message,
        string $category = 'MANUAL',
        ?int $enrollmentId = null,
        ?int $userId = null
    ): WhatsappBroadcastLog {
        $normalizedPhone = $this->normalizePhone($phone);

        $log = WhatsappBroadcastLog::create([
            'user_id' => $userId ?? auth()->id(),
            'enrollment_id' => $enrollmentId,
            'recipient_name' => $recipientName,
            'recipient_phone' => $normalizedPhone,
            'category' => $category,
            'message' => $this->parseSpintax($message),
            'status' => 'SENDING',
            'scheduled_at' => now(),
        ]);

        return $this->deliverExistingLog($log, triggerCircuitBreaker: false);
    }

    /**
     * Eksekusi pengiriman HTTP untuk satu baris log (baik instan maupun dari antrean).
     */
    public function deliverExistingLog(WhatsappBroadcastLog $log, bool $triggerCircuitBreaker = false): WhatsappBroadcastLog
    {
        $setting = WhatsappSetting::current();
        $normalizedPhone = $this->normalizePhone($log->recipient_phone);
        $status = 'SIMULATED';
        $responseText = 'Mode Simulasi aktif — pesan dicatat di log tanpa dikirim ke gateway eksternal.';

        if ($setting->is_enabled && $setting->provider !== 'SIMULATION' && filled($setting->api_url)) {
            try {
                $response = match ($setting->provider) {
                    'FONNTE' => Http::withHeaders(['Authorization' => (string) $setting->api_token])
                        ->timeout(15)
                        ->post($setting->api_url, ['target' => $normalizedPhone, 'message' => $log->message]),
                    'WABLAS' => Http::withHeaders(['Authorization' => (string) $setting->api_token])
                        ->timeout(15)
                        ->post($setting->api_url, ['phone' => $normalizedPhone, 'message' => $log->message]),
                    'WA_CLOUD_API' => Http::withToken((string) $setting->api_token)
                        ->timeout(15)
                        ->post($setting->api_url, [
                            'messaging_product' => 'whatsapp',
                            'to' => $normalizedPhone,
                            'type' => 'text',
                            'text' => ['body' => $log->message],
                        ]),
                    'MPWA' => Http::timeout(15)->post($setting->api_url, array_filter([
                        'api_key' => $setting->api_token,
                        'sender' => $setting->sender_number ? $this->normalizePhone($setting->sender_number) : null,
                        'number' => $normalizedPhone,
                        'message' => $log->message,
                    ], fn ($v) => $v !== null && $v !== '')),
                    'CUSTOM_API' => $this->dispatchCustomApi($setting, $normalizedPhone, $log->message),
                    default => null,
                };

                if ($response && $response->successful()) {
                    $json = $response->json();
                    $logicalFail = is_array($json) && (
                        ($json['status'] ?? null) === false
                        || ($json['success'] ?? null) === false
                    );

                    $status = $logicalFail ? 'FAILED' : 'SENT';
                    $responseText = substr($response->body(), 0, 500);
                } else {
                    $status = 'FAILED';
                    $responseText = $response ? ("HTTP {$response->status()}: " . substr($response->body(), 0, 450)) : 'Provider tidak merespons.';
                }
            } catch (\Throwable $e) {
                $status = 'FAILED';
                $responseText = substr($e->getMessage(), 0, 500);
            }
        }

        $log->update([
            'recipient_phone' => $normalizedPhone,
            'status' => $status,
            'provider_response' => $responseText,
            'sent_at' => now(),
        ]);

        if ($triggerCircuitBreaker) {
            if ($status === 'FAILED') {
                $fails = (int) $setting->consecutive_failures + 1;
                $updates = ['consecutive_failures' => $fails];
                if ($fails >= self::MAX_CONSECUTIVE_FAILURES) {
                    $updates['is_queue_paused'] = true;
                }
                $setting->update($updates);
            } else {
                if ((int) $setting->consecutive_failures > 0) {
                    $setting->update(['consecutive_failures' => 0]);
                }
            }
        }

        return $log->fresh();
    }

    protected function dispatchCustomApi(WhatsappSetting $setting, string $phone, string $message)
    {
        $phoneField = trim((string) ($setting->phone_field ?: 'number'));
        $messageField = trim((string) ($setting->message_field ?: 'message'));
        $tokenField = trim((string) ($setting->token_field ?: 'api_key'));
        $senderField = trim((string) ($setting->sender_field ?? ''));

        $payload = [
            $phoneField => $phone,
            $messageField => $message,
        ];

        if ($senderField !== '' && filled($setting->sender_number)) {
            $payload[$senderField] = $this->normalizePhone((string) $setting->sender_number);
        }

        $client = Http::timeout(15);

        switch ($setting->auth_type) {
            case 'BEARER':
                if (filled($setting->api_token)) {
                    $client = $client->withToken((string) $setting->api_token);
                }
                break;
            case 'HEADER_RAW':
                if (filled($setting->api_token)) {
                    $client = $client->withHeaders(['Authorization' => (string) $setting->api_token]);
                }
                break;
            case 'HEADER_X_API_KEY':
                if (filled($setting->api_token)) {
                    $client = $client->withHeaders(['X-API-Key' => (string) $setting->api_token]);
                }
                break;
            case 'BODY_API_KEY':
                if (filled($setting->api_token)) {
                    $payload[$tokenField] = (string) $setting->api_token;
                }
                break;
            case 'NONE':
            default:
                break;
        }

        return match ($setting->http_method) {
            'GET' => $client->get($setting->api_url, $payload),
            'POST_FORM' => $client->asForm()->post($setting->api_url, $payload),
            default => $client->post($setting->api_url, $payload),
        };
    }

    /**
     * Ambil daftar target jamaah per segmen beserta relasi untuk personalisasi.
     *
     * @return Collection<int, PilgrimEnrollment>
     */
    protected function querySegmentTargets(string $segment, int $seasonId): Collection
    {
        $query = PilgrimEnrollment::with([
            'pilgrim.district',
            'kbihu',
            'healthRecord',
            'payment',
            'document',
            'openMitigationCases',
        ])
            ->where('hajj_season_id', $seasonId)
            ->activeDeparting()
            ->whereHas('pilgrim', fn ($q) => $q->where('phone_is_valid', true)->whereNotNull('phone_mobile'));

        return match ($segment) {
            'BELUM_LUNAS' => $query
                ->whereHas('healthRecord', fn ($q) => $q->whereIn('istithaah_status', ['MEMENUHI', 'MEMENUHI_DENGAN_PENDAMPINGAN']))
                ->whereHas('payment', fn ($q) => $q->where('payment_status', '!=', 'LUNAS'))
                ->get(),
            'BELUM_PASPOR' => $query
                ->whereHas('payment', fn ($q) => $q->where('payment_status', 'LUNAS'))
                ->whereHas('document', fn ($q) => $q->where('passport_status', 'BELUM')->orWhere('biovisa_status', 'BELUM'))
                ->get(),
            'BELUM_DAM' => $query
                ->whereHas('payment', fn ($q) => $q
                    ->where('payment_status', 'LUNAS')
                    ->where(fn ($d) => $d->whereNull('dam_status')->orWhere('dam_status', '!=', 'SUDAH'))
                )
                ->get(),
            'MITIGASI_KRITIS' => $query
                ->whereHas('openMitigationCases', fn ($q) => $q->whereIn('severity', ['CRITICAL', 'HIGH']))
                ->get(),
            'PENGGABUNGAN_DISETUJUI' => $this->scopeApprovedMergerQuery($query, $seasonId)->get(),
            'PENGGABUNGAN_BELUM_PASPOR' => $this->scopeApprovedMergerQuery($query, $seasonId)
                ->where(fn ($sub) => $sub
                    ->whereDoesntHave('document')
                    ->orWhereHas('document', fn ($d) => $d->where('passport_status', '!=', 'SUDAH')->whereNull('passport_collected_at'))
                )
                ->get(),
            default => collect(),
        };
    }

    protected function scopeApprovedMergerQuery($query, int $seasonId)
    {
        $approvedMergedPorsi = MahramMerger::where('hajj_season_id', $seasonId)
            ->where('status', 'DISETUJUI')
            ->pluck('merged_no_porsi')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $query->where(function ($sub) use ($approvedMergedPorsi) {
            if ($approvedMergedPorsi !== []) {
                $sub->whereHas('pilgrim', fn ($p) => $p->whereIn('no_porsi', $approvedMergedPorsi));
            }
            $sub->orWhere(function ($q) {
                $q->whereIn('quota_category', ['PENGGABUNGAN_MAHRAM', 'PENDAMPING_LANSIA'])
                    ->where('departure_status', 'BERANGKAT');
            });
        });
    }

    public function hasCollectedPassport(?PilgrimEnrollment $enrollment): bool
    {
        $doc = $enrollment?->document;

        return $doc !== null && ($doc->passport_status === 'SUDAH' || $doc->passport_collected_at !== null);
    }

    /**
     * @return array{pilgrim: ?Pilgrim, enrollment: ?PilgrimEnrollment, has_passport: bool, phone: ?string}
     */
    public function resolveMergerContext(MahramMerger $merger, bool $fresh = false): array
    {
        if (! $fresh && $merger->id && isset(self::$mergerContextCache[$merger->id])) {
            return self::$mergerContextCache[$merger->id];
        }

        $pilgrim = $merger->mergedPilgrim
            ?? ($merger->merged_no_porsi ? Pilgrim::where('no_porsi', $merger->merged_no_porsi)->first() : null);

        $enrollment = null;
        if ($pilgrim) {
            $enrollment = PilgrimEnrollment::with(['hajjSeason', 'document', 'kbihu', 'payment'])
                ->where('hajj_season_id', $merger->hajj_season_id)
                ->where('pilgrim_id', $pilgrim->id)
                ->first();
        }

        $ctx = [
            'pilgrim' => $pilgrim,
            'enrollment' => $enrollment,
            'has_passport' => $this->hasCollectedPassport($enrollment),
            'phone' => $pilgrim?->phone_mobile,
        ];

        if ($merger->id) {
            self::$mergerContextCache[$merger->id] = $ctx;
        }

        return $ctx;
    }

    public function buildWaMeUrl(string $phone, string $message): string
    {
        $normalized = $this->normalizePhone($phone);

        return 'https://wa.me/' . $normalized . '?text=' . rawurlencode($message);
    }

    public function buildMergerApprovalMessage(MahramMerger $merger, ?PilgrimEnrollment $enrollment = null, bool $appendFooter = true): string
    {
        $season = $merger->hajjSeason ?? $enrollment?->hajjSeason ?? HajjSeason::active();
        $stage2Range = $season ? $season->stage2PeriodLabel() : 'jadwal Pelunasan Tahap II';
        $hoursTxt = $season?->repayment_hours ? " ({$season->repayment_hours})" : '';
        $passportDeadlineTxt = $season?->passport_deadline
            ? ' paling lambat ' . HajjSeason::formatDateLong($season->passport_deadline)
            : '';

        $jenisLabel = match ($merger->merger_type) {
            'MAHRAM_SUAMI_ISTRI' => 'Penggabungan Mahram (Suami/Istri)',
            'MAHRAM_ORTU_ANAK' => 'Penggabungan Mahram (Orang Tua/Anak)',
            'LANSIA_ANAK_KANDUNG' => 'Pendampingan Lansia',
            default => 'Penggabungan / Pendampingan',
        };

        $hasPassport = $this->hasCollectedPassport($enrollment);
        $partnerInfo = $merger->primary_name
            ? " dengan {$merger->primary_name} (No. Porsi {$merger->primary_no_porsi})"
            : '';

        if (! $hasPassport) {
            $template = "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}),\n\n"
                . "Alhamdulillah, usulan {$jenisLabel} Anda{$partnerInfo} telah *DISETUJUI* dan masuk daftar Pelunasan Tahap II (*{$stage2Range}*{$hoursTxt}).\n\n"
                . "*PENGINGAT PASPOR:*\n"
                . "Berdasarkan data kami, paspor Anda *BELUM tercatat terkumpul*. Mohon *SEGERA mengumpulkan paspor asli* ke Kantor Kementerian Haji dan Umrah Kota Pasuruan{$passportDeadlineTxt} agar proses verifikasi dan BioVisa tidak tertunda.\n\n"
                . 'Terima kasih.';
        } else {
            $template = "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}),\n\n"
                . "Alhamdulillah, usulan {$jenisLabel} Anda{$partnerInfo} telah *DISETUJUI* dan masuk daftar Pelunasan Tahap II (*{$stage2Range}*{$hoursTxt}).\n\n"
                . "Paspor Anda sudah tercatat terkumpul di sistem kami. Mohon memastikan Istithaah kesehatan terpenuhi dan menyelesaikan pelunasan Bipih pada jadwal Tahap II.\n\n"
                . 'Terima kasih.';
        }

        $setting = WhatsappSetting::current();

        return $this->renderTemplate($template, [
            '{nama}' => (string) ($merger->merged_name ?: $enrollment?->pilgrim?->full_name ?: 'Jamaah'),
            '{no_porsi}' => (string) ($merger->merged_no_porsi ?: $enrollment?->pilgrim?->no_porsi ?: '-'),
            '{deadline}' => $season?->passport_deadline?->format('d/m/Y') ?? $stage2Range,
            '{kecamatan}' => (string) ($enrollment?->pilgrim?->district?->name ?? 'Kota Pasuruan'),
            '{kbihu}' => (string) ($enrollment?->kbihu?->name ?? 'Mandiri'),
        ], $appendFooter && (bool) $setting->append_opt_in_footer);
    }

    /**
     * Masukkan notifikasi persetujuan penggabungan (+ pengingat paspor otomatis) untuk 1 usulan ke antrean Anti-Ban.
     *
     * @return array{queued: bool, phone: ?string, has_passport: bool, scheduled_at: ?Carbon, message: string, wa_me_url: ?string, error: ?string}
     */
    public function enqueueMergerApprovalNotification(
        MahramMerger $merger,
        ?string $overridePhone = null,
        ?string $customMessage = null,
        ?int $userId = null
    ): array {
        $ctx = $this->resolveMergerContext($merger);
        $pilgrim = $ctx['pilgrim'];
        $enrollment = $ctx['enrollment'];
        $hasPassport = $ctx['has_passport'];

        $rawPhone = trim((string) ($overridePhone ?: $ctx['phone'] ?: ''));
        $normalizedPhone = $rawPhone !== '' ? $this->normalizePhone($rawPhone) : '';
        $message = trim((string) $customMessage) !== ''
            ? trim((string) $customMessage)
            : $this->buildMergerApprovalMessage($merger, $enrollment, true);

        if (strlen($normalizedPhone) < 10) {
            return [
                'queued' => false,
                'phone' => null,
                'has_passport' => $hasPassport,
                'scheduled_at' => null,
                'message' => $message,
                'wa_me_url' => null,
                'error' => "Nomor HP/WA jamaah {$merger->merged_name} ({$merger->merged_no_porsi}) belum diisi atau tidak valid.",
            ];
        }

        // Jika operator mengisikan nomor HP baru yang valid, simpan juga ke profil jamaah
        if ($pilgrim && $overridePhone && ($pilgrim->phone_mobile !== $normalizedPhone || ! $pilgrim->phone_is_valid)) {
            $pilgrim->update([
                'phone_mobile' => $normalizedPhone,
                'phone_is_valid' => true,
            ]);
        }

        $setting = WhatsappSetting::current();
        $dailyLimit = max(1, (int) $setting->daily_limit);
        $dailyUsed = $this->getDailySentCount() + $this->getQueuedCount();
        if ($dailyUsed >= $dailyLimit) {
            return [
                'queued' => false,
                'phone' => $normalizedPhone,
                'has_passport' => $hasPassport,
                'scheduled_at' => null,
                'message' => $message,
                'wa_me_url' => $this->buildWaMeUrl($normalizedPhone, $message),
                'error' => "Kuota harian Anti-Ban sudah penuh ({$dailyUsed}/{$dailyLimit}). Gunakan tombol WA Web atau lanjutkan besok.",
            ];
        }

        $minDelay = max(3, (int) $setting->min_delay_seconds);
        $maxDelay = max($minDelay, (int) $setting->max_delay_seconds);
        $lastQueuedTime = WhatsappBroadcastLog::where('status', 'QUEUED')->max('scheduled_at');
        $scheduledAt = $lastQueuedTime
            ? Carbon::parse($lastQueuedTime)->addSeconds(random_int($minDelay, $maxDelay))
            : now()->addSeconds(2);
        $scheduledAt = $this->adjustToWorkingWindow($scheduledAt, $setting);

        $category = $hasPassport ? 'PENGGABUNGAN_DISETUJUI' : 'PENGGABUNGAN_BELUM_PASPOR';

        WhatsappBroadcastLog::create([
            'user_id' => $userId ?? auth()->id(),
            'enrollment_id' => $enrollment?->id,
            'recipient_name' => $merger->merged_name ?: ($pilgrim?->full_name ?? 'Jamaah Penggabung'),
            'recipient_phone' => $normalizedPhone,
            'category' => $category,
            'message' => $message,
            'status' => 'QUEUED',
            'provider_response' => 'Menunggu antrean Anti-Ban (jadwal: ' . $scheduledAt->format('d/m H:i:s') . ')',
            'scheduled_at' => $scheduledAt,
        ]);

        return [
            'queued' => true,
            'phone' => $normalizedPhone,
            'has_passport' => $hasPassport,
            'scheduled_at' => $scheduledAt,
            'message' => $message,
            'wa_me_url' => $this->buildWaMeUrl($normalizedPhone, $message),
            'error' => null,
        ];
    }

    /**
     * Hitung ringkasan segmen & kuota Anti-Ban sebelum operator menjadwalkan broadcast.
     *
     * @return array<string, mixed>
     */
    public function getSegmentPreview(string $segment, int $seasonId): array
    {
        $setting = WhatsappSetting::current();
        $targets = $this->querySegmentTargets($segment, $seasonId);

        $cooldownHours = max(0, (int) $setting->cooldown_hours);
        $recentPhones = $this->getRecentPhonesInCooldown($segment, $cooldownHours);

        $seen = [];
        $eligible = 0;
        $skippedCooldown = 0;

        foreach ($targets as $enr) {
            $phone = $this->normalizePhone((string) $enr->pilgrim?->phone_mobile);
            if (strlen($phone) < 10 || isset($seen[$phone])) {
                continue;
            }
            $seen[$phone] = true;

            if (isset($recentPhones[$phone])) {
                $skippedCooldown++;
                continue;
            }
            $eligible++;
        }

        $dailySent = $this->getDailySentCount();
        $queuedNow = $this->getQueuedCount();
        $dailyLimit = max(1, (int) $setting->daily_limit);
        $batchLimit = max(1, (int) $setting->batch_limit);
        $dailyRemaining = max(0, $dailyLimit - $dailySent - $queuedNow);
        $willQueue = min($eligible, $batchLimit, $dailyRemaining);

        $minDelay = max(3, (int) $setting->min_delay_seconds);
        $maxDelay = max($minDelay, (int) $setting->max_delay_seconds);
        $avgDelay = ($minDelay + $maxDelay) / 2;
        $restEvery = max(0, (int) $setting->rest_every_messages);
        $restMinutes = max(0, (int) $setting->rest_minutes);
        $restBlocks = ($restEvery > 0 && $willQueue > $restEvery) ? (int) floor(($willQueue - 1) / $restEvery) : 0;
        $estimatedMinutes = $willQueue > 0
            ? (int) ceil((($willQueue * $avgDelay) / 60) + ($restBlocks * $restMinutes))
            : 0;

        return [
            'total_segment' => count($seen),
            'skipped_cooldown' => $skippedCooldown,
            'eligible' => $eligible,
            'daily_sent' => $dailySent,
            'queued_now' => $queuedNow,
            'daily_limit' => $dailyLimit,
            'daily_remaining' => $dailyRemaining,
            'batch_limit' => $batchLimit,
            'will_queue' => $willQueue,
            'estimated_minutes' => $estimatedMinutes,
            'within_working_hours' => $this->isWithinWorkingHours($setting),
        ];
    }

    /**
     * @return array<string, true>
     */
    protected function getRecentPhonesInCooldown(string $segment, int $cooldownHours): array
    {
        if ($cooldownHours <= 0) {
            return [];
        }

        $cutoff = now()->subHours($cooldownHours);

        $phones = WhatsappBroadcastLog::where('category', $segment)
            ->whereIn('status', ['QUEUED', 'SENDING', 'SENT', 'SIMULATED'])
            ->where(function ($q) use ($cutoff) {
                $q->where('sent_at', '>=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('sent_at')->where('created_at', '>=', $cutoff);
                    });
            })
            ->pluck('recipient_phone')
            ->all();

        $map = [];
        foreach ($phones as $p) {
            $map[$this->normalizePhone((string) $p)] = true;
        }

        return $map;
    }

    /**
     * Antrekan broadcast segmen dengan pengaman Anti-Ban penuh (jeda acak, batas gelombang,
     * kuota harian, cooldown duplikat, spintax, jam kerja, dan jeda istirahat).
     *
     * @return array<string, mixed>
     */
    public function enqueueBroadcastBySegment(
        string $segment,
        int $seasonId,
        ?string $customMessage = null,
        ?int $userId = null
    ): array {
        $season = HajjSeason::find($seasonId);
        $setting = WhatsappSetting::current();
        $targets = $this->querySegmentTargets($segment, $seasonId);

        $minDelay = max(3, (int) $setting->min_delay_seconds);
        $maxDelay = max($minDelay, (int) $setting->max_delay_seconds);
        $batchLimit = max(1, (int) $setting->batch_limit);
        $dailyLimit = max(1, (int) $setting->daily_limit);
        $restEvery = max(0, (int) $setting->rest_every_messages);
        $restMinutes = max(0, (int) $setting->rest_minutes);
        $cooldownHours = max(0, (int) $setting->cooldown_hours);

        $dailyUsed = $this->getDailySentCount() + $this->getQueuedCount();
        $dailyRemaining = max(0, $dailyLimit - $dailyUsed);
        $maxToQueue = min($batchLimit, $dailyRemaining);

        $recentPhones = $this->getRecentPhonesInCooldown($segment, $cooldownHours);
        $seenPhones = [];

        $lastQueuedTime = WhatsappBroadcastLog::where('status', 'QUEUED')
            ->max('scheduled_at');

        $cursor = $lastQueuedTime
            ? Carbon::parse($lastQueuedTime)->addSeconds(random_int($minDelay, $maxDelay))
            : now()->addSeconds(2);
        $cursor = $this->adjustToWorkingWindow($cursor, $setting);

        $queued = 0;
        $skippedCooldown = 0;
        $skippedQuota = 0;
        $firstScheduledAt = null;
        $lastScheduledAt = null;

        foreach ($targets as $enr) {
            $pilgrim = $enr->pilgrim;
            if (! $pilgrim?->phone_mobile) {
                continue;
            }

            $normalizedPhone = $this->normalizePhone($pilgrim->phone_mobile);
            if (strlen($normalizedPhone) < 10 || isset($seenPhones[$normalizedPhone])) {
                continue;
            }
            $seenPhones[$normalizedPhone] = true;

            if (isset($recentPhones[$normalizedPhone])) {
                $skippedCooldown++;
                continue;
            }

            if ($queued >= $maxToQueue) {
                $skippedQuota++;
                continue;
            }

            $deadline = match ($segment) {
                'BELUM_LUNAS' => $season?->repayment_deadline?->format('d/m/Y') ?? 'jadwal penutupan',
                'BELUM_PASPOR', 'PENGGABUNGAN_BELUM_PASPOR', 'PENGGABUNGAN_DISETUJUI' => $season?->passport_deadline?->format('d/m/Y') ?? 'jadwal pengumpulan',
                default => '-',
            };

            if (! $customMessage && in_array($segment, ['PENGGABUNGAN_DISETUJUI', 'PENGGABUNGAN_BELUM_PASPOR'], true)) {
                $merger = MahramMerger::with('hajjSeason')
                    ->where('hajj_season_id', $seasonId)
                    ->where('merged_no_porsi', $pilgrim->no_porsi)
                    ->latest('id')
                    ->first();

                if ($merger) {
                    $rendered = $this->buildMergerApprovalMessage($merger, $enr, true);
                } else {
                    $hasPassport = $this->hasCollectedPassport($enr);
                    $stage2Range = $season ? $season->stage2PeriodLabel() : 'Pelunasan Tahap II';
                    $fallbackTpl = ! $hasPassport
                        ? "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), Alhamdulillah usulan penggabungan/pendampingan Anda telah DISETUJUI (Pelunasan Tahap II: {$stage2Range}). Paspor Anda BELUM tercatat terkumpul — mohon SEGERA mengumpulkan paspor asli ke Kantor Kemenhaj Kota Pasuruan (batas {deadline})."
                        : "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), Alhamdulillah usulan penggabungan/pendampingan Anda telah DISETUJUI (Pelunasan Tahap II: {$stage2Range}). Paspor Anda sudah tercatat terkumpul, silakan lanjutkan proses Istithaah & Pelunasan Tahap II.";

                    $rendered = $this->renderTemplate($fallbackTpl, [
                        '{nama}' => (string) $pilgrim->full_name,
                        '{no_porsi}' => (string) $pilgrim->no_porsi,
                        '{deadline}' => $deadline,
                        '{kecamatan}' => (string) ($pilgrim->district?->name ?? 'Kota Pasuruan'),
                        '{kbihu}' => (string) ($enr->kbihu?->name ?? 'Mandiri'),
                    ], (bool) $setting->append_opt_in_footer);
                }
            } else {
                $template = $customMessage ?: match ($segment) {
                    'BELUM_LUNAS' => (string) $setting->repayment_reminder_template,
                    'BELUM_PASPOR' => (string) $setting->passport_reminder_template,
                    'BELUM_DAM' => "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), Alhamdulillah pelunasan BPIH Anda sudah tercatat LUNAS. Namun data *pembayaran DAM* Anda belum tercatat di SISKOHAT. Mohon segera menyelesaikan pembayaran DAM melalui bank/lembaga resmi atau berkoordinasi dengan Kemenhaj Kota Pasuruan / {kbihu}. Terima kasih.",
                    default => "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), terdapat catatan mitigasi prioritas pada berkas haji Anda. Mohon segera berkoordinasi dengan Kemenhaj Kota Pasuruan / KBIHU.",
                };

                $rendered = $this->renderTemplate($template, [
                    '{nama}' => (string) $pilgrim->full_name,
                    '{no_porsi}' => (string) $pilgrim->no_porsi,
                    '{deadline}' => $deadline,
                    '{kecamatan}' => (string) ($pilgrim->district?->name ?? 'Kota Pasuruan'),
                    '{kbihu}' => (string) ($enr->kbihu?->name ?? 'Mandiri'),
                ], (bool) $setting->append_opt_in_footer);
            }

            if ($queued > 0) {
                $stepSeconds = random_int($minDelay, $maxDelay);
                if ($restEvery > 0 && $restMinutes > 0 && ($queued % $restEvery) === 0) {
                    $stepSeconds += ($restMinutes * 60);
                }
                $cursor = $this->adjustToWorkingWindow($cursor->copy()->addSeconds($stepSeconds), $setting);
            }

            WhatsappBroadcastLog::create([
                'user_id' => $userId ?? auth()->id(),
                'enrollment_id' => $enr->id,
                'recipient_name' => $pilgrim->full_name,
                'recipient_phone' => $normalizedPhone,
                'category' => $segment,
                'message' => $rendered,
                'status' => 'QUEUED',
                'provider_response' => 'Menunggu antrean Anti-Ban (jadwal: ' . $cursor->format('d/m H:i:s') . ')',
                'scheduled_at' => $cursor->copy(),
            ]);

            $firstScheduledAt ??= $cursor->copy();
            $lastScheduledAt = $cursor->copy();
            $queued++;
        }

        return [
            'queued' => $queued,
            'skipped_cooldown' => $skippedCooldown,
            'skipped_quota' => $skippedQuota,
            'daily_remaining_after' => max(0, $dailyRemaining - $queued),
            'first_scheduled_at' => $firstScheduledAt,
            'last_scheduled_at' => $lastScheduledAt,
            'deferred_to_working_hours' => $firstScheduledAt ? $firstScheduledAt->gt(now()->addMinutes(2)) : false,
        ];
    }

    /**
     * Backward-compatible entry point (dipakai oleh Artisan command sim:send-reminders).
     */
    public function broadcastBySegment(string $segment, int $seasonId, ?string $customMessage = null, ?int $userId = null): int
    {
        $summary = $this->enqueueBroadcastBySegment($segment, $seasonId, $customMessage, $userId);

        return (int) $summary['queued'];
    }

    /**
     * Proses maksimal 1 pesan antrean yang sudah jatuh tempo secara atomik (mencegah kirim ganda & burst).
     */
    public function processNextDueQueuedMessage(bool $ignoreWorkingHours = false): ?WhatsappBroadcastLog
    {
        $setting = WhatsappSetting::current();

        if ($setting->is_queue_paused) {
            return null;
        }

        if (! $ignoreWorkingHours && ! $this->isWithinWorkingHours($setting)) {
            return null;
        }

        if ($this->getDailySentCount() >= max(1, (int) $setting->daily_limit)) {
            return null;
        }

        $candidate = WhatsappBroadcastLog::where('status', 'QUEUED')
            ->where(function ($q) {
                $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
            })
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->first();

        if (! $candidate) {
            return null;
        }

        // Klaim atomik agar dua tab browser / cron tidak mungkin mengirim baris yang sama
        $claimed = WhatsappBroadcastLog::where('id', $candidate->id)
            ->where('status', 'QUEUED')
            ->update(['status' => 'SENDING']);

        if ($claimed === 0) {
            return null;
        }

        $delivered = $this->deliverExistingLog($candidate->fresh(), triggerCircuitBreaker: true);

        // Pastikan pesan antrean berikutnya tetap memiliki jeda aman minimal (anti-burst)
        $this->enforceMinimumGapForNextQueued($setting);

        return $delivered;
    }

    protected function enforceMinimumGapForNextQueued(WhatsappSetting $setting): void
    {
        $minDelay = max(3, (int) $setting->min_delay_seconds);
        $maxDelay = max($minDelay, (int) $setting->max_delay_seconds);

        $next = WhatsappBroadcastLog::where('status', 'QUEUED')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->first();

        if ($next && (! $next->scheduled_at || $next->scheduled_at->lt(now()->addSeconds($minDelay)))) {
            $nextTime = $this->adjustToWorkingWindow(now()->addSeconds(random_int($minDelay, $maxDelay)), $setting);
            $next->update([
                'scheduled_at' => $nextTime,
                'provider_response' => 'Menunggu jeda aman Anti-Ban (jadwal: ' . $nextTime->format('d/m H:i:s') . ')',
            ]);
        }
    }

    public function pauseQueue(): void
    {
        WhatsappSetting::current()->update(['is_queue_paused' => true]);
    }

    /**
     * Lanjutkan antrean & jadwalkan ulang item yang sempat tertunda agar tidak terkirim sekaligus (anti-burst).
     */
    public function resumeQueue(): void
    {
        $setting = WhatsappSetting::current();
        $setting->update([
            'is_queue_paused' => false,
            'consecutive_failures' => 0,
        ]);

        $minDelay = max(3, (int) $setting->min_delay_seconds);
        $maxDelay = max($minDelay, (int) $setting->max_delay_seconds);
        $restEvery = max(0, (int) $setting->rest_every_messages);
        $restMinutes = max(0, (int) $setting->rest_minutes);

        $queuedItems = WhatsappBroadcastLog::where('status', 'QUEUED')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        $cursor = $this->adjustToWorkingWindow(now()->addSeconds(3), $setting);

        foreach ($queuedItems as $index => $item) {
            if ($index > 0) {
                $step = random_int($minDelay, $maxDelay);
                if ($restEvery > 0 && $restMinutes > 0 && ($index % $restEvery) === 0) {
                    $step += ($restMinutes * 60);
                }
                $cursor = $this->adjustToWorkingWindow($cursor->copy()->addSeconds($step), $setting);
            }

            $item->update([
                'scheduled_at' => $cursor->copy(),
                'provider_response' => 'Antrean dilanjutkan (jadwal: ' . $cursor->format('d/m H:i:s') . ')',
            ]);
        }
    }

    public function cancelQueuedMessages(): int
    {
        return WhatsappBroadcastLog::where('status', 'QUEUED')->update([
            'status' => 'CANCELLED',
            'provider_response' => 'Dibatalkan oleh operator sebelum terkirim.',
        ]);
    }

    /**
     * Ringkasan status antrean aktif untuk tampilan live progress di halaman Broadcast.
     *
     * @return array<string, mixed>
     */
    public function getQueueStatus(): array
    {
        $setting = WhatsappSetting::current();
        $queuedCount = WhatsappBroadcastLog::where('status', 'QUEUED')->count();
        $sendingCount = WhatsappBroadcastLog::where('status', 'SENDING')->count();
        $nextQueued = WhatsappBroadcastLog::where('status', 'QUEUED')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->first();

        $secondsUntilNext = null;
        if ($nextQueued?->scheduled_at) {
            $secondsUntilNext = max(0, now()->diffInSeconds($nextQueued->scheduled_at, false));
        }

        return [
            'queued_count' => $queuedCount,
            'sending_count' => $sendingCount,
            'has_pending' => ($queuedCount + $sendingCount) > 0,
            'is_paused' => (bool) $setting->is_queue_paused,
            'consecutive_failures' => (int) $setting->consecutive_failures,
            'circuit_broken' => (bool) $setting->is_queue_paused && (int) $setting->consecutive_failures >= self::MAX_CONSECUTIVE_FAILURES,
            'within_working_hours' => $this->isWithinWorkingHours($setting),
            'working_hours_only' => (bool) $setting->working_hours_only,
            'working_hour_window' => ($setting->working_hour_start ?: '08:00') . '–' . ($setting->working_hour_end ?: '16:00') . ' WIB',
            'daily_sent' => $this->getDailySentCount(),
            'daily_limit' => max(1, (int) $setting->daily_limit),
            'next_recipient' => $nextQueued?->recipient_name,
            'next_scheduled_at' => $nextQueued?->scheduled_at,
            'seconds_until_next' => $secondsUntilNext,
        ];
    }
}
