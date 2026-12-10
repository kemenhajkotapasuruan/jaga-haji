<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FamilyGroup extends Model
{
    protected $fillable = [
        'group_code',
        'name',
        'phone_reference',
        'address_reference',
        'notes',
    ];

    public function pilgrims(): HasMany
    {
        return $this->hasMany(Pilgrim::class);
    }
}
