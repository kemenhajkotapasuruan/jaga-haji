<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PilgrimDocument extends Model
{
    use LogsActivity;

    protected $fillable = [
        'enrollment_id',
        'passport_status',
        'passport_no',
        'passport_expired_at',
        'passport_collected_at',
        'passport_sent_at',
        'passport_sent_status',
        'biovisa_status',
        'biovisa_no',
        'biovisa_at',
        'has_endorsement',
        'has_payment_doc',
        'has_vaccine_meningitis',
        'has_vaccine_covid',
        'has_kitas',
        'has_supporting_doc',
        'has_photo',
        'doc_uploaded',
        'doc_upload_note',
        'verification_status',
        'verified_at',
        'verified_by_name',
        'verification_note',
    ];

    protected $casts = [
        'passport_expired_at' => 'date',
        'passport_collected_at' => 'date',
        'passport_sent_at' => 'date',
        'biovisa_at' => 'date',
        'verified_at' => 'date',
        'has_endorsement' => 'boolean',
        'has_payment_doc' => 'boolean',
        'has_vaccine_meningitis' => 'boolean',
        'has_vaccine_covid' => 'boolean',
        'has_kitas' => 'boolean',
        'has_supporting_doc' => 'boolean',
        'has_photo' => 'boolean',
        'doc_uploaded' => 'boolean',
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
