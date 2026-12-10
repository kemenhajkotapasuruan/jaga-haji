<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OperationalTag extends Model
{
    protected $fillable = ['name', 'slug', 'color', 'description'];

    public function enrollments(): BelongsToMany
    {
        return $this->belongsToMany(PilgrimEnrollment::class, 'enrollment_operational_tag');
    }
}
