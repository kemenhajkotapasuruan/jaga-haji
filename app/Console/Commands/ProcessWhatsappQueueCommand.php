<?php

namespace App\Console\Commands;

use App\Services\Notification\WhatsappGatewayService;
use Illuminate\Console\Command;

class ProcessWhatsappQueueCommand extends Command
{
    protected $signature = 'whatsapp:process-queue
        {--limit=3 : Maksimal pesan jatuh tempo yang diproses dalam satu kali eksekusi}
        {--force-hours : Abaikan pembatasan jam kerja}';

    protected $description = 'Proses antrean pesan WhatsApp yang sudah jatuh tempo sesuai aturan Anti-Ban (jeda acak & batas harian).';

    public function handle(WhatsappGatewayService $gateway): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $ignoreHours = (bool) $this->option('force-hours');
        $processed = 0;

        for ($i = 0; $i < $limit; $i++) {
            $log = $gateway->processNextDueQueuedMessage(ignoreWorkingHours: $ignoreHours);
            if (! $log) {
                break;
            }

            $processed++;
            $this->line("[{$log->status}] {$log->recipient_name} ({$log->recipient_phone})");
        }

        $this->info("Selesai memproses {$processed} pesan antrean WhatsApp.");

        return self::SUCCESS;
    }
}
