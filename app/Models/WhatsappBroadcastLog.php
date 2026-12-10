<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappBroadcastLog extends Model
{
    protected $fillable = [
        'user_id',
        'enrollment_id',
        'recipient_name',
        'recipient_phone',
        'category',
        'message',
        'status',
        'provider_response',
        'scheduled_at',
        'sent_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }
}
