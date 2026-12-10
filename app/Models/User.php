<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'kbihu_id',
        'district_id',
        'phone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function kbihu(): BelongsTo
    {
        return $this->belongsTo(Kbihu::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function assignedMitigations(): HasMany
    {
        return $this->hasMany(MitigationCase::class, 'assigned_to');
    }

    public function isAdminKbihu(): bool
    {
        return $this->role === 'admin_kbihu';
    }

    public function isPetugasKua(): bool
    {
        return $this->role === 'petugas_kua';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isOperatorPhu(): bool
    {
        return $this->role === 'operator_phu';
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    public function canManageOperations(): bool
    {
        return in_array($this->role, ['super_admin', 'operator_phu'], true);
    }

    public function canEditEnrollments(): bool
    {
        return in_array($this->role, ['super_admin', 'operator_phu', 'petugas_kua'], true);
    }

    public function canFollowUpMitigation(): bool
    {
        return in_array($this->role, ['super_admin', 'operator_phu', 'petugas_kua', 'admin_kbihu'], true);
    }

    public function canViewMasterData(): bool
    {
        return in_array($this->role, ['super_admin', 'operator_phu', 'pimpinan'], true);
    }
}
