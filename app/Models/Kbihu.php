<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kbihu extends Model
{
    protected $fillable = [
        'code',
        'name',
        'aliases',
        'pic_name',
        'pic_phone',
        'is_non_kbihu',
    ];

    protected $casts = [
        'aliases' => 'array',
        'is_non_kbihu' => 'boolean',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(PilgrimEnrollment::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
