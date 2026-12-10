<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportColumnPreset extends Model
{
    protected $fillable = [
        'name',
        'source_type',
        'column_map',
        'is_default',
    ];

    protected $casts = [
        'column_map' => 'array',
        'is_default' => 'boolean',
    ];
}
