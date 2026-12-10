<?php

namespace App\Services\Notification;

use App\Models\HajjSeason;
use App\Models\PilgrimEnrollment;
use App\Models\WhatsappBroadcastLog;
use App\Models\WhatsappSetting;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class WhatsappGatewayService
{
    public const MAX_CONSECUTIVE_FAILURES = 3;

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
            'MITIGASI_KRITIS' => $query
                ->whereHas('openMitigationCases', fn ($q) => $q->whereIn('severity', ['CRITICAL', 'HIGH']))
                ->get(),
            default => collect(),
        };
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
                'BELUM_PASPOR' => $season?->passport_deadline?->format('d/m/Y') ?? 'jadwal pengumpulan',
                default => '-',
            };

            $template = $customMessage ?: match ($segment) {
                'BELUM_LUNAS' => (string) $setting->repayment_reminder_template,
                'BELUM_PASPOR' => (string) $setting->passport_reminder_template,
                default => "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), terdapat catatan mitigasi prioritas pada berkas haji Anda. Mohon segera berkoordinasi dengan Kemenhaj Kota Pasuruan / KBIHU.",
            };

            $rendered = $this->renderTemplate($template, [
                '{nama}' => (string) $pilgrim->full_name,
                '{no_porsi}' => (string) $pilgrim->no_porsi,
                '{deadline}' => $deadline,
                '{kecamatan}' => (string) ($pilgrim->district?->name ?? 'Kota Pasuruan'),
                '{kbihu}' => (string) ($enr->kbihu?->name ?? 'Mandiri'),
            ], (bool) $setting->append_opt_in_footer);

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
