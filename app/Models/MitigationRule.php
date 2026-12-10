<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MitigationRule extends Model
{
    protected $fillable = [
        'rule_code',
        'name',
        'category',
        'severity',
        'is_active',
        'threshold_value',
        'description',
        'wa_template',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
