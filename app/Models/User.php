<?php

namespace App\Models;

use App\Enums\UserType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'nim_nidn',
        'name',
        'email',
        'password',
        'user_type',
        'prodi',
        'fakultas',
        'angkatan',
        'is_active',
        'api_synced_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'angkatan' => 'integer',
            'is_active' => 'boolean',
            'api_synced_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nim_nidn', 'name', 'email', 'user_type', 'prodi', 'fakultas', 'angkatan', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'author_id');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'issued_to_user_id');
    }

    public function isStaffOrAdmin(): bool
    {
        return $this->hasAnyRole(['petugas_perpus', 'super_admin']);
    }
}
