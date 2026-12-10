<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MitigationLog extends Model
{
    protected $fillable = [
        'mitigation_case_id',
        'user_id',
        'action_type',
        'notes',
        'attachment_path',
    ];

    public function mitigationCase(): BelongsTo
    {
        return $this->belongsTo(MitigationCase::class, 'mitigation_case_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
