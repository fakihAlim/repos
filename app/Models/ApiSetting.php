<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ApiSetting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'campus_name',
        'mode',
        'base_url',
        'bearer_token',
        'timeout_seconds',
        'ip_whitelist',
        'is_enabled',
        'updated_by_id',
    ];

    protected $hidden = [
        'bearer_token',
    ];

    protected function casts(): array
    {
        return [
            'bearer_token' => 'encrypted',
            'timeout_seconds' => 'integer',
            'is_enabled' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['campus_name', 'mode', 'base_url', 'timeout_seconds', 'ip_whitelist', 'is_enabled'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    /**
     * @return list<string>
     */
    public function allowedIps(): array
    {
        if (empty($this->ip_whitelist)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $this->ip_whitelist) ?: [])));
    }
}
