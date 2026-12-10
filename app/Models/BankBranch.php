<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankBranch extends Model
{
    protected $fillable = ['bank_id', 'user_code', 'branch_name'];

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->bank?->name ?? '') . ' - ' . $this->branch_name);
    }
}
