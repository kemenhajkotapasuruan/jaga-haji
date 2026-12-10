<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilgrimDelegation extends Model
{
    protected $fillable = [
        'pilgrim_id',
        'previous_holder_name',
        'new_holder_name',
        'reason',
        'relationship',
        'delegated_at',
        'letter_no',
        'notes',
    ];

    protected $casts = [
        'delegated_at' => 'date',
    ];

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }
}
