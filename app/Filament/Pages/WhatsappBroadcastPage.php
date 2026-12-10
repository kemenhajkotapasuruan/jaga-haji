<?php

namespace App\Filament\Pages;

use App\Models\HajjSeason;
use App\Models\WhatsappBroadcastLog;
use App\Models\WhatsappSetting;
use App\Services\Notification\WhatsappGatewayService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class WhatsappBroadcastPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'Administrasi Sistem';

    protected static ?string $navigationLabel = 'WhatsApp & Pengingat';

    protected static ?string $title = 'Gateway WhatsApp & Pengingat Anti-Ban';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.whatsapp-broadcast-page';

    public ?array $settingData = [];
    public string $segment = 'BELUM_LUNAS';
    public ?int $seasonId = null;
    public ?string $customMessage = null;
    public ?string $testPhone = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageOperations() ?? false;
    }

    public function mount(): void
    {
        $setting = WhatsappSetting::current();
        $this->seasonId = HajjSeason::active()?->id;
        $this->form->fill($setting->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Konfigurasi Gateway WhatsApp (MPWA / Custom API / Fonnte / Wablas / Cloud API)')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('provider')
                            ->label('Provider Gateway')
                            ->live()
                            ->options([
                                'SIMULATION' => 'Mode Simulasi (Aman untuk Uji Coba)',
                                'MPWA' => 'MPWA / Self-Hosted WA Gateway (cth. wa.eljay.my.id)',
                                'CUSTOM_API' => 'Custom REST API (Provider Lain / Bebas Atur Parameter)',
                                'FONNTE' => 'Fonnte API',
                                'WABLAS' => 'Wablas API',
                                'WA_CLOUD_API' => 'Meta WhatsApp Cloud API (Resmi)',
                            ])
                            ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                                if ($state === 'MPWA' && blank($get('api_url'))) {
                                    $set('api_url', 'https://wa.eljay.my.id/send-message');
                                } elseif ($state === 'FONNTE' && blank($get('api_url'))) {
                                    $set('api_url', 'https://api.fonnte.com/send');
                                }
                            })
                            ->required(),
                        Forms\Components\Toggle::make('is_enabled')
                            ->label('Aktifkan Pengiriman Otomatis')
                            ->inline(false),
                        Forms\Components\TextInput::make('api_url')
                            ->label('Endpoint API URL')
                            ->placeholder(fn (Forms\Get $get) => match ($get('provider')) {
                                'MPWA' => 'https://wa.eljay.my.id/send-message',
                                'CUSTOM_API' => 'https://wa.eljay.my.id/api/send-message',
                                'WABLAS' => 'https://solo.wablas.com/api/send-message',
                                'WA_CLOUD_API' => 'https://graph.facebook.com/v19.0/{phone_number_id}/messages',
                                default => 'https://api.fonnte.com/send',
                            })
                            ->helperText('Masukkan URL endpoint pengiriman pesan persis seperti di dokumentasi API dashboard gateway Anda.')
                            ->extraInputAttributes(['autocomplete' => 'off']),
                        Forms\Components\TextInput::make('api_token')
                            ->label('API Key / Token')
                            ->password()
                            ->revealable()
                            ->extraInputAttributes(['autocomplete' => 'new-password']),
                        Forms\Components\TextInput::make('sender_number')
                            ->label('Nomor Pengirim / Device (Format 628xxx)')
                            ->placeholder('6281234567890')
                            ->helperText('Wajib diisi untuk MPWA / wa.eljay.my.id sesuai nomor WA yang terhubung di dashboard gateway.')
                            ->extraInputAttributes(['autocomplete' => 'off']),
                        Forms\Components\TextInput::make('reminder_days_before_deadline')
                            ->label('Jendela Pengingat (H-N Hari)')
                            ->numeric()
                            ->default(14),

                        Forms\Components\Fieldset::make('Pengaturan Parameter Custom REST API')
                            ->columns(3)
                            ->visible(fn (Forms\Get $get) => $get('provider') === 'CUSTOM_API')
                            ->schema([
                                Forms\Components\Select::make('http_method')
                                    ->label('Metode HTTP')
                                    ->options([
                                        'POST_JSON' => 'POST (JSON Body)',
                                        'POST_FORM' => 'POST (Form Data)',
                                        'GET' => 'GET (Query Parameter)',
                                    ])
                                    ->default('POST_JSON')
                                    ->required(),
                                Forms\Components\Select::make('auth_type')
                                    ->label('Cara Kirim API Key / Token')
                                    ->options([
                                        'BODY_API_KEY' => 'Di dalam Body / Query (api_key)',
                                        'BEARER' => 'Header: Authorization: Bearer {token}',
                                        'HEADER_RAW' => 'Header: Authorization: {token}',
                                        'HEADER_X_API_KEY' => 'Header: X-API-Key: {token}',
                                        'NONE' => 'Tanpa Autentikasi',
                                    ])
                                    ->default('BODY_API_KEY')
                                    ->required(),
                                Forms\Components\TextInput::make('token_field')
                                    ->label('Nama Field API Key')
                                    ->default('api_key')
                                    ->helperText('Contoh: api_key, token, key'),
                                Forms\Components\TextInput::make('phone_field')
                                    ->label('Nama Field Nomor Tujuan')
                                    ->default('number')
                                    ->helperText('Contoh: number, phone, target, to')
                                    ->required(),
                                Forms\Components\TextInput::make('message_field')
                                    ->label('Nama Field Isi Pesan')
                                    ->default('message')
                                    ->helperText('Contoh: message, text, msg')
                                    ->required(),
                                Forms\Components\TextInput::make('sender_field')
                                    ->label('Nama Field Pengirim (Opsional)')
                                    ->default('sender')
                                    ->helperText('Kosongkan jika API tidak memerlukan parameter sender'),
                            ]),
                    ]),

                Forms\Components\Section::make('Pengaman Anti-Ban WhatsApp (Jeda Acak, Kuota Harian & Jam Kerja)')
                    ->description('Melindungi nomor pengirim (MPWA / non-resmi) agar tidak terdeteksi spam oleh WhatsApp. Sistem otomatis menjeda antrean bila terjadi 3x gagal berturut-turut.')
                    ->columns(4)
                    ->schema([
                        Forms\Components\TextInput::make('min_delay_seconds')
                            ->label('Jeda Minimal (Detik)')
                            ->numeric()
                            ->minValue(3)
                            ->maxValue(300)
                            ->default(12)
                            ->helperText('Rekomendasi: 12–15 dtk')
                            ->required(),
                        Forms\Components\TextInput::make('max_delay_seconds')
                            ->label('Jeda Maksimal (Detik)')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(600)
                            ->default(25)
                            ->helperText('Rekomendasi: 25–35 dtk')
                            ->required(),
                        Forms\Components\TextInput::make('batch_limit')
                            ->label('Maks. / Gelombang')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(500)
                            ->default(25)
                            ->helperText('Pesan per sekali klik')
                            ->required(),
                        Forms\Components\TextInput::make('daily_limit')
                            ->label('Batas Kuota / Hari')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(1000)
                            ->default(100)
                            ->helperText('Nomor baru: 30–50')
                            ->required(),
                        Forms\Components\TextInput::make('rest_every_messages')
                            ->label('Istirahat Tiap N Pesan')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(200)
                            ->default(20)
                            ->helperText('0 = tanpa istirahat ekstra'),
                        Forms\Components\TextInput::make('rest_minutes')
                            ->label('Lama Istirahat (Menit)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(60)
                            ->default(5)
                            ->helperText('Jeda pendinginan batch'),
                        Forms\Components\TextInput::make('cooldown_hours')
                            ->label('Cegah Duplikat (Jam)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(168)
                            ->default(24)
                            ->helperText('Lewati nomor yg sudah dikirim'),
                        Forms\Components\Toggle::make('append_opt_in_footer')
                            ->label('Footer Simpan Nomor & Balas 2 Arah')
                            ->helperText('Dorong jamaah menyimpan nomor & membalas pesan')
                            ->inline(false)
                            ->default(true),
                        Forms\Components\Toggle::make('working_hours_only')
                            ->label('Batasi Hanya di Jam Kerja')
                            ->helperText('Di luar jam kerja otomatis dijadwalkan pagi berikutnya')
                            ->live()
                            ->inline(false)
                            ->default(true)
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('working_hour_start')
                            ->label('Jam Mulai (WIB)')
                            ->placeholder('08:00')
                            ->default('08:00')
                            ->visible(fn (Forms\Get $get) => (bool) $get('working_hours_only'))
                            ->regex('/^\d{2}:\d{2}$/'),
                        Forms\Components\TextInput::make('working_hour_end')
                            ->label('Jam Selesai (WIB)')
                            ->placeholder('16:00')
                            ->default('16:00')
                            ->visible(fn (Forms\Get $get) => (bool) $get('working_hours_only'))
                            ->regex('/^\d{2}:\d{2}$/'),
                    ]),

                Forms\Components\Section::make('Template Pesan Pengingat (Mendukung Personalisasi & Spintax)')
                    ->description('Variabel tersedia: {nama}, {no_porsi}, {deadline}, {kecamatan}, {kbihu}. Gunakan {Opsi A|Opsi B} untuk variasi kalimat acak Anti-Ban.')
                    ->schema([
                        Forms\Components\Textarea::make('repayment_reminder_template')
                            ->label('Template Pengingat Pelunasan BPIH')
                            ->rows(3),
                        Forms\Components\Textarea::make('passport_reminder_template')
                            ->label('Template Pengingat Paspor & BioVisa')
                            ->rows(3),
                    ]),
            ])
            ->statePath('settingData');
    }

    public function saveSettings(): void
    {
        $state = $this->form->getState();

        $minDelay = max(3, (int) ($state['min_delay_seconds'] ?? 12));
        $maxDelay = max($minDelay, (int) ($state['max_delay_seconds'] ?? 25));
        $state['min_delay_seconds'] = $minDelay;
        $state['max_delay_seconds'] = $maxDelay;

        WhatsappSetting::current()->update($state);
        $this->form->fill(WhatsappSetting::current()->toArray());

        Notification::make()
            ->title('Pengaturan Gateway & Anti-Ban disimpan')
            ->success()
            ->send();
    }

    public function sendTestMessage(): void
    {
        if (blank($this->testPhone)) {
            Notification::make()->title('Masukkan nomor WA tujuan tes terlebih dahulu')->warning()->send();

            return;
        }

        $state = $this->form->getState();
        $minDelay = max(3, (int) ($state['min_delay_seconds'] ?? 12));
        $state['min_delay_seconds'] = $minDelay;
        $state['max_delay_seconds'] = max($minDelay, (int) ($state['max_delay_seconds'] ?? 25));
        WhatsappSetting::current()->update($state);

        $log = app(WhatsappGatewayService::class)->sendMessage(
            $this->testPhone,
            'Uji Koneksi Gateway',
            "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.}, ini adalah pesan uji koneksi Gateway WhatsApp dari JAGA HAJI Kota Pasuruan.",
            'TEST_GATEWAY',
            null,
            auth()->id()
        );

        if ($log->status === 'SENT') {
            Notification::make()
                ->title('Pesan Tes Berhasil Terkirim')
                ->body('Respon gateway: ' . $log->provider_response)
                ->success()
                ->send();
        } elseif ($log->status === 'SIMULATED') {
            Notification::make()
                ->title('Tercatat di Mode Simulasi')
                ->body('Ubah Provider Gateway dari Mode Simulasi ke MPWA / Custom REST API untuk mengirim pesan sungguhan.')
                ->warning()
                ->send();
        } else {
            Notification::make()
                ->title('Gagal Mengirim Pesan Tes')
                ->body($log->provider_response)
                ->danger()
                ->send();
        }
    }

    public function sendBroadcast(): void
    {
        $seasonId = $this->seasonId ?? HajjSeason::active()?->id;
        if (! $seasonId) {
            Notification::make()->title('Musim haji belum dipilih')->danger()->send();

            return;
        }

        $summary = app(WhatsappGatewayService::class)->enqueueBroadcastBySegment(
            $this->segment,
            $seasonId,
            $this->customMessage ?: null,
            auth()->id()
        );

        if ($summary['queued'] === 0) {
            $reason = $summary['skipped_cooldown'] > 0
                ? "{$summary['skipped_cooldown']} nomor sudah menerima pesan serupa dalam jendela cooldown."
                : ($summary['daily_remaining_after'] === 0
                    ? 'Kuota harian Anti-Ban telah tercapai. Lanjutkan besok atau naikkan batas harian.'
                    : 'Tidak ada jamaah yang memenuhi kriteria segmen dengan nomor HP valid.');

            Notification::make()
                ->title('Tidak Ada Pesan yang Masuk Antrean')
                ->body($reason)
                ->warning()
                ->send();

            return;
        }

        $body = "Total {$summary['queued']} pesan masuk antrean aman Anti-Ban.";
        if ($summary['skipped_cooldown'] > 0) {
            $body .= " {$summary['skipped_cooldown']} nomor dilewati (cooldown duplikat).";
        }
        if ($summary['skipped_quota'] > 0) {
            $body .= " {$summary['skipped_quota']} sisanya dapat dikirim pada gelombang berikutnya.";
        }
        if ($summary['deferred_to_working_hours'] && $summary['first_scheduled_at']) {
            $body .= ' Pengiriman otomatis dimulai pada jam kerja: ' . $summary['first_scheduled_at']->format('d/m/Y H:i') . ' WIB.';
        } else {
            $body .= ' Biarkan halaman ini terbuka agar pengiriman bertahap berjalan otomatis.';
        }

        Notification::make()
            ->title("Antrean Broadcast Siap ({$summary['queued']} Pesan)")
            ->body($body)
            ->success()
            ->send();
    }

    /**
     * Dipanggil otomatis setiap 5 detik oleh wire:poll saat ada antrean aktif.
     */
    public function processDueQueue(): void
    {
        app(WhatsappGatewayService::class)->processNextDueQueuedMessage();
    }

    public function pauseQueue(): void
    {
        app(WhatsappGatewayService::class)->pauseQueue();
        Notification::make()->title('Antrean pengiriman dijeda sementara')->warning()->send();
    }

    public function resumeQueue(): void
    {
        app(WhatsappGatewayService::class)->resumeQueue();
        Notification::make()
            ->title('Antrean dilanjutkan dengan jeda aman Anti-Ban')
            ->body('Jadwal ulang otomatis diterapkan agar tidak terjadi lonjakan pengiriman mendadak.')
            ->success()
            ->send();
    }

    public function cancelQueue(): void
    {
        $cancelled = app(WhatsappGatewayService::class)->cancelQueuedMessages();
        Notification::make()
            ->title("{$cancelled} pesan antrean dibatalkan")
            ->info()
            ->send();
    }

    public function getSegmentPreview(): array
    {
        $seasonId = $this->seasonId ?? HajjSeason::active()?->id;
        if (! $seasonId) {
            return [
                'total_segment' => 0,
                'skipped_cooldown' => 0,
                'eligible' => 0,
                'daily_sent' => 0,
                'queued_now' => 0,
                'daily_limit' => 100,
                'daily_remaining' => 100,
                'batch_limit' => 25,
                'will_queue' => 0,
                'estimated_minutes' => 0,
                'within_working_hours' => true,
            ];
        }

        return app(WhatsappGatewayService::class)->getSegmentPreview($this->segment, $seasonId);
    }

    public function getQueueStatus(): array
    {
        return app(WhatsappGatewayService::class)->getQueueStatus();
    }

    public function getRecentLogs()
    {
        return WhatsappBroadcastLog::with('user')
            ->orderByRaw("CASE status WHEN 'SENDING' THEN 0 WHEN 'QUEUED' THEN 1 ELSE 2 END")
            ->latest('id')
            ->limit(30)
            ->get();
    }
}
