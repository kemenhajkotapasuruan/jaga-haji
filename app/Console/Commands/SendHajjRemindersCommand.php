<?php

namespace App\Console\Commands;

use App\Models\HajjSeason;
use App\Models\WhatsappSetting;
use App\Services\Notification\WhatsappGatewayService;
use Illuminate\Console\Command;

class SendHajjRemindersCommand extends Command
{
    protected $signature = 'sim:send-reminders {--force : Kirim pengingat tanpa memeriksa jendela H-N deadline}';

    protected $description = 'Kirim pengingat WhatsApp otomatis untuk pelunasan BPIH dan pengumpulan paspor menjelang deadline.';

    public function handle(WhatsappGatewayService $gateway): int
    {
        $season = HajjSeason::active();
        if (! $season) {
            $this->warn('Tidak ada musim haji aktif.');
            return self::SUCCESS;
        }

        $setting = WhatsappSetting::current();
        $daysWindow = $setting->reminder_days_before_deadline ?? 14;
        $force = (bool) $this->option('force');
        $total = 0;

        if ($force || ($season->repayment_deadline && now()->diffInDays($season->repayment_deadline, false) <= $daysWindow && now()->lte($season->repayment_deadline))) {
            $count = $gateway->broadcastBySegment('BELUM_LUNAS', $season->id);
            $this->info("Pengingat Pelunasan BPIH diproses: {$count} jamaah.");
            $total += $count;
        }

        if ($force || ($season->passport_deadline && now()->diffInDays($season->passport_deadline, false) <= $daysWindow && now()->lte($season->passport_deadline))) {
            $count = $gateway->broadcastBySegment('BELUM_PASPOR', $season->id);
            $this->info("Pengingat Paspor/BioVisa diproses: {$count} jamaah.");
            $total += $count;
        }

        $this->info("Total pengingat diproses: {$total}");
        return self::SUCCESS;
    }
}
