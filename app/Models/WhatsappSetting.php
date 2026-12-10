<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    protected $fillable = [
        'provider',
        'api_url',
        'api_token',
        'sender_number',
        'http_method',
        'auth_type',
        'phone_field',
        'message_field',
        'token_field',
        'sender_field',
        'is_enabled',
        'reminder_days_before_deadline',
        'min_delay_seconds',
        'max_delay_seconds',
        'batch_limit',
        'daily_limit',
        'rest_every_messages',
        'rest_minutes',
        'cooldown_hours',
        'working_hours_only',
        'working_hour_start',
        'working_hour_end',
        'append_opt_in_footer',
        'is_queue_paused',
        'consecutive_failures',
        'repayment_reminder_template',
        'passport_reminder_template',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'working_hours_only' => 'boolean',
        'append_opt_in_footer' => 'boolean',
        'is_queue_paused' => 'boolean',
        'min_delay_seconds' => 'integer',
        'max_delay_seconds' => 'integer',
        'batch_limit' => 'integer',
        'daily_limit' => 'integer',
        'rest_every_messages' => 'integer',
        'rest_minutes' => 'integer',
        'cooldown_hours' => 'integer',
        'consecutive_failures' => 'integer',
    ];

    public static function current(): self
    {
        return static::firstOrCreate([], [
            'provider' => 'SIMULATION',
            'is_enabled' => true,
            'reminder_days_before_deadline' => 14,
            'min_delay_seconds' => 12,
            'max_delay_seconds' => 25,
            'batch_limit' => 25,
            'daily_limit' => 100,
            'rest_every_messages' => 20,
            'rest_minutes' => 5,
            'cooldown_hours' => 24,
            'working_hours_only' => true,
            'working_hour_start' => '08:00',
            'working_hour_end' => '16:00',
            'append_opt_in_footer' => true,
            'is_queue_paused' => false,
            'consecutive_failures' => 0,
            'repayment_reminder_template' => "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), mohon segera menyelesaikan Pelunasan BPIH sebelum batas akhir {deadline}. Terima kasih - Kemenhaj Kota Pasuruan.",
            'passport_reminder_template' => "{Assalamu'alaikum|Assalamu'alaikum Wr. Wb.} {Bapak/Ibu|Yth. Bapak/Ibu} {nama} (No. Porsi {no_porsi}), mohon segera melengkapi pengumpulan Paspor & perekaman BioVisa sebelum {deadline}. Terima kasih - Kemenhaj Kota Pasuruan.",
        ]);
    }
}
