<x-filament-panels::page>
    @php
        $queue = $this->getQueueStatus();
        $preview = $this->getSegmentPreview();
        $quotaPct = min(100, (int) round(($queue['daily_sent'] / max(1, $queue['daily_limit'])) * 100));
    @endphp

    <div class="space-y-6">
        {{-- Panel Status Antrean Anti-Ban Realtime --}}
        @if ($queue['has_pending'] || $queue['circuit_broken'])
            <div
                wire:key="wa-queue-banner-{{ ($queue['has_pending'] && ! $queue['is_paused']) ? 'active' : 'idle' }}"
                @if ($queue['has_pending'] && ! $queue['is_paused']) wire:poll.5s="processDueQueue" @endif
                class="rounded-xl border p-4 shadow-sm {{ $queue['circuit_broken'] ? 'bg-red-50 border-red-300 dark:bg-red-950/30 dark:border-red-800' : 'bg-amber-50/80 border-amber-300 dark:bg-amber-950/25 dark:border-amber-700' }}"
            >
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if ($queue['circuit_broken'])
                                <x-filament::badge color="danger">JEDA OTOMATIS (CIRCUIT BREAKER)</x-filament::badge>
                            @elseif ($queue['is_paused'])
                                <x-filament::badge color="warning">ANTREAN DIJEDA</x-filament::badge>
                            @elseif (! $queue['within_working_hours'] && $queue['working_hours_only'])
                                <x-filament::badge color="info">MENUNGGU JAM KERJA ({{ $queue['working_hour_window'] }})</x-filament::badge>
                            @else
                                <x-filament::badge color="success">PENGIRIMAN ANTI-BAN AKTIF</x-filament::badge>
                            @endif
                            <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                Sisa Antrean: {{ $queue['queued_count'] }} pesan
                            </span>
                            <span class="text-xs text-gray-600 dark:text-gray-400">
                                • Kuota Hari Ini: {{ $queue['daily_sent'] }} / {{ $queue['daily_limit'] }} ({{ $quotaPct }}%)
                            </span>
                        </div>

                        @if ($queue['circuit_broken'])
                            <p class="text-xs text-red-700 dark:text-red-300">
                                Terjadi {{ $queue['consecutive_failures'] }}x kegagalan pengiriman berturut-turut. Antrean dijeda otomatis agar nomor pengirim aman. Periksa koneksi/scan QR di dashboard gateway (wa.eljay.my.id), lalu klik <strong>Lanjutkan Antrean</strong>.
                            </p>
                        @elseif ($queue['next_recipient'])
                            <p class="text-xs text-gray-700 dark:text-gray-300">
                                Penerima berikutnya: <strong>{{ $queue['next_recipient'] }}</strong>
                                @if ($queue['next_scheduled_at'])
                                    — jadwal kirim <strong>{{ $queue['next_scheduled_at']->format('d/m H:i:s') }} WIB</strong>
                                    @if (! $queue['is_paused'] && $queue['seconds_until_next'] !== null && $queue['seconds_until_next'] <= 600)
                                        ({{ $queue['seconds_until_next'] > 0 ? "±{$queue['seconds_until_next']} detik lagi" : 'memproses...' }})
                                    @endif
                                @endif
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($queue['is_paused'])
                            <x-filament::button wire:click="resumeQueue" color="success" size="sm" icon="heroicon-o-play">
                                Lanjutkan Antrean
                            </x-filament::button>
                        @else
                            <x-filament::button wire:click="pauseQueue" color="warning" size="sm" icon="heroicon-o-pause">
                                Jeda Antrean
                            </x-filament::button>
                        @endif

                        @if ($queue['queued_count'] > 0)
                            <x-filament::button
                                wire:click="cancelQueue"
                                wire:confirm="Batalkan seluruh {{ $queue['queued_count'] }} pesan yang masih menunggu di antrean?"
                                color="danger"
                                size="sm"
                                icon="heroicon-o-x-mark"
                            >
                                Batalkan Sisa
                            </x-filament::button>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- Broadcast Massal Mode Anti-Ban --}}
        <x-filament::section
            heading="Kirim Broadcast Pengingat Massal (Mode Anti-Ban)"
            description="Pesan tidak dikirim sekaligus dalam 1 detik, melainkan dimasukkan ke antrean dengan jeda acak, variasi kalimat (spintax), batas gelombang, serta cegah kirim ganda."
        >
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="text-sm font-medium block mb-1">Segmen Target Jamaah</label>
                    <select wire:model.live="segment" class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 text-sm">
                        <option value="BELUM_LUNAS">Sudah Istithaah — Belum Lunas BPIH</option>
                        <option value="BELUM_DAM">Sudah Lunas BPIH — Belum Bayar DAM</option>
                        <option value="BELUM_PASPOR">Sudah Lunas — Belum Paspor / BioVisa</option>
                        <option value="PENGGABUNGAN_BELUM_PASPOR">Penggabungan/Pendamping Disetujui — Belum Kumpul Paspor</option>
                        <option value="PENGGABUNGAN_DISETUJUI">Penggabungan/Pendamping Disetujui (Semua — Cek Paspor Otomatis)</option>
                        <option value="MITIGASI_KRITIS">Kasus Mitigasi Kritis &amp; Tinggi Aktif</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="text-sm font-medium block mb-1">Pesan Kustom (Opsional — kosongkan untuk pakai template bawaan)</label>
                    <input type="text"
                           wire:model="customMessage"
                           placeholder="Gunakan {nama}, {no_porsi}, {deadline}, {kecamatan}, {kbihu} &amp; spintax {Salam|Assalamu'alaikum}"
                           class="w-full rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 text-sm" />
                </div>
            </div>

            {{-- Preview Keamanan Anti-Ban --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4 p-3 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 text-xs">
                <div>
                    <div class="text-gray-500">Target Valid Segmen</div>
                    <div class="text-base font-bold text-gray-900 dark:text-white">{{ $preview['total_segment'] }} jamaah</div>
                </div>
                <div>
                    <div class="text-gray-500">Lewati (Cooldown)</div>
                    <div class="text-base font-bold text-amber-600">{{ $preview['skipped_cooldown'] }} nomor</div>
                </div>
                <div>
                    <div class="text-gray-500">Masuk Gelombang Ini</div>
                    <div class="text-base font-bold text-emerald-600">{{ $preview['will_queue'] }} pesan</div>
                    <div class="text-[11px] text-gray-500">Maks {{ $preview['batch_limit'] }}/gelombang</div>
                </div>
                <div>
                    <div class="text-gray-500">Sisa Kuota Hari Ini</div>
                    <div class="text-base font-bold {{ $preview['daily_remaining'] > 0 ? 'text-primary-600' : 'text-red-600' }}">
                        {{ $preview['daily_remaining'] }} / {{ $preview['daily_limit'] }}
                    </div>
                </div>
                <div>
                    <div class="text-gray-500">Estimasi Durasi Aman</div>
                    <div class="text-base font-bold text-gray-900 dark:text-white">
                        {{ $preview['estimated_minutes'] > 0 ? "±{$preview['estimated_minutes']} menit" : '-' }}
                    </div>
                    <div class="text-[11px] {{ $preview['within_working_hours'] ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $preview['within_working_hours'] ? 'Jam kerja aktif' : 'Dijadwalkan jam kerja' }}
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-filament::button wire:click="sendBroadcast" color="success" icon="heroicon-o-shield-check">
                    Antrekan Broadcast Aman ({{ $preview['will_queue'] }} Pesan)
                </x-filament::button>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    Tips: Biarkan halaman ini terbuka selama antrean berjalan (atau pasang cron <code>php artisan whatsapp:process-queue</code> di server hosting).
                </span>
            </div>
        </x-filament::section>

        {{-- Form Pengaturan Gateway & Anti-Ban --}}
        <form wire:submit="saveSettings" class="space-y-4">
            {{ $this->form }}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <div class="flex items-center gap-2">
                    <input type="text"
                           wire:model="testPhone"
                           placeholder="No. WA Tes (cth. 081234567890)"
                           autocomplete="off"
                           class="w-60 rounded-lg border-gray-300 dark:bg-gray-900 dark:border-gray-700 text-sm" />
                    <x-filament::button type="button" wire:click="sendTestMessage" color="info" icon="heroicon-o-bolt">
                        Uji Kirim Tes
                    </x-filament::button>
                </div>
                <x-filament::button type="submit" color="primary" icon="heroicon-o-check">
                    Simpan Pengaturan Gateway &amp; Anti-Ban
                </x-filament::button>
            </div>
        </form>

        {{-- Riwayat & Antrean Pengiriman --}}
        <x-filament::section heading="Antrean & Riwayat Pengiriman WhatsApp Terakhir">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left divide-y divide-gray-200 dark:divide-gray-700">
                    <thead>
                        <tr class="text-xs uppercase text-gray-500">
                            <th class="py-2 px-3">Waktu / Jadwal</th>
                            <th class="py-2 px-3">Penerima</th>
                            <th class="py-2 px-3">No. WA</th>
                            <th class="py-2 px-3">Segmen</th>
                            <th class="py-2 px-3">Pesan</th>
                            <th class="py-2 px-3">Status &amp; Respon</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->getRecentLogs() as $log)
                            @php
                                $badgeColor = match ($log->status) {
                                    'SENT' => 'success',
                                    'FAILED' => 'danger',
                                    'QUEUED' => 'info',
                                    'SENDING' => 'warning',
                                    'CANCELLED' => 'gray',
                                    default => 'warning',
                                };
                            @endphp
                            <tr>
                                <td class="py-2 px-3 whitespace-nowrap text-xs">
                                    @if ($log->sent_at)
                                        {{ $log->sent_at->format('d/m/Y H:i:s') }}
                                    @elseif ($log->scheduled_at)
                                        <span class="text-amber-600 font-medium">Jadwal: {{ $log->scheduled_at->format('d/m H:i:s') }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="py-2 px-3 font-medium">{{ $log->recipient_name }}</td>
                                <td class="py-2 px-3">{{ $log->recipient_phone }}</td>
                                <td class="py-2 px-3"><x-filament::badge color="info">{{ $log->category }}</x-filament::badge></td>
                                <td class="py-2 px-3 text-xs max-w-xs">{{ \Illuminate\Support\Str::limit($log->message, 95) }}</td>
                                <td class="py-2 px-3">
                                    <x-filament::badge :color="$badgeColor">
                                        {{ $log->status }}
                                    </x-filament::badge>
                                    @if ($log->provider_response)
                                        <p class="text-[11px] text-gray-500 mt-1 max-w-xs truncate" title="{{ $log->provider_response }}">
                                            {{ \Illuminate\Support\Str::limit($log->provider_response, 70) }}
                                        </p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-4 text-center text-gray-400">Belum ada riwayat broadcast.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
