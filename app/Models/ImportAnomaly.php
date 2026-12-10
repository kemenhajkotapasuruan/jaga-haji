<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportAnomaly extends Model
{
    protected $fillable = [
        'import_batch_id',
        'row_number',
        'no_porsi',
        'anomaly_type',
        'field_name',
        'existing_value',
        'incoming_value',
        'resolution_status',
        'resolved_by',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
