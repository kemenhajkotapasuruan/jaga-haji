<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilgrimFile extends Model
{
    protected $fillable = [
        'pilgrim_id',
        'enrollment_id',
        'document_type',
        'title',
        'file_path',
        'mime_type',
        'file_size',
        'is_verified',
        'uploaded_by',
        'notes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
    ];

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(Pilgrim::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(PilgrimEnrollment::class, 'enrollment_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
