<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilgrimMutation extends Model
{
    protected $fillable = [
        'hajj_season_id',
        'pilgrim_id',
        'no_porsi',
        'pilgrim_name',
        'direction',
        'origin_city',
        'origin_province',
        'origin_embarkation',
        'destination_city',
        'destination_province',
        'destination_embarkation',
        'bank_name',
        'bank_branch_name',
        'reason',
        'input_date',
        'letter_no',
        'letter_date',
        'letter_file_path',
        'status',
        'is_past_deadline',
    ];

    protected $casts = [
        'input_date' => 'date',
        'letter_date' => 'date',
        'is_past_deadline' => 'boolean',
    ];

    public function hajjSeason(): BelongsTo
    {
        return $this->belongsTo(HajjSeason::class);
    }

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }
}
