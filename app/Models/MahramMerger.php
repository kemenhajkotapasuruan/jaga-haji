<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahramMerger extends Model
{
    protected $fillable = [
        'hajj_season_id',
        'province_name',
        'primary_no_porsi',
        'primary_pilgrim_id',
        'primary_name',
        'primary_age',
        'primary_city',
        'primary_address',
        'merged_no_porsi',
        'merged_pilgrim_id',
        'merged_name',
        'merged_city',
        'merged_address',
        'merged_registered_at',
        'depart_from_home_city',
        'home_city_detection_source',
        'merger_type',
        'letter_no',
        'letter_date',
        'entered_by',
        'proposed_at',
        'status',
        'approved_at',
        'approved_by',
        'rejected_at',
        'rejected_by',
        'notes',
        'document_path',
        'primary_photo_path',
        'merged_photo_path',
    ];

    protected $casts = [
        'merged_registered_at' => 'date',
        'depart_from_home_city' => 'boolean',
        'letter_date' => 'date',
        'proposed_at' => 'date',
        'approved_at' => 'date',
        'rejected_at' => 'date',
    ];

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function primaryPilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class, 'primary_pilgrim_id');
    }

    public function mergedPilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class, 'merged_pilgrim_id');
    }
}
