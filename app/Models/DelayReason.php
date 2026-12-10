<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DelayReason extends Model
{
    protected $fillable = ['code', 'name'];

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }
}
