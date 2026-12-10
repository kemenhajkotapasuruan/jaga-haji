<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'hajj_season_id',
        'source_type',
        'file_name',
        'file_path',
        'total_rows',
        'inserted_rows',
        'updated_rows',
        'anomaly_rows',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function anomalies(): HasMany
    {
        return $this->hasMany(ImportAnomaly::class);
    }
}
