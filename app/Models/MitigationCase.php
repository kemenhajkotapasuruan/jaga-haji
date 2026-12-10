<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MitigationCase extends Model
{
    protected $fillable = [
        'enrollment_id',
        'rule_code',
        'category',
        'severity',
        'title',
        'description',
        'status',
        'assigned_to',
        'due_date',
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'due_date' => 'date',
        'resolved_at' => 'datetime',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MitigationLog::class, 'mitigation_case_id');
    }
}
