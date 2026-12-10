<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PilgrimHealthRecord extends Model
{
    use LogsActivity;

    protected $fillable = [
        'enrollment_id',
        'istithaah_status',
        'raw_istithaah_text',
        'needs_companion',
        'medical_notes',
        'synced_at',
    ];

    protected $casts = [
        'needs_companion' => 'boolean',
        'synced_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }
}
