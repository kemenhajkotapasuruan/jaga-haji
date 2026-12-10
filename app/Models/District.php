<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $fillable = [
        'province_code',
        'province_name',
        'city_code',
        'city_name',
        'name',
    ];

    public function subdistricts(): HasMany
    {
        return $this->hasMany(Subdistrict::class);
    }

    public function pilgrims(): HasMany
    {
        return $this->hasMany(Pilgrim::class);
    }
}
