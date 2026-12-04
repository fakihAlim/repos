<?php

namespace App\Livewire\Admin;

use App\Models\ApiSetting;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
#[Title('Pengaturan & Audit Log')]
class SystemSettings extends Component
{
    use WithPagination;

    public string $activeTab = 'audit';

    public string $campus_name = '';

    public string $mode = 'mock';

    public string $base_url = '';

    public string $bearer_token = '';

    public int $timeout_seconds = 5;

    public string $ip_whitelist = '';

    public bool $is_enabled = true;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user->isStaffOrAdmin(), 403);

        $setting = ApiSetting::query()->first();
        if ($setting) {
            $this->campus_name = $setting->campus_name;
            $this->mode = $setting->mode;
            $this->base_url = $setting->base_url;
            $this->timeout_seconds = $setting->timeout_seconds;
            $this->ip_whitelist = (string) ($setting->ip_whitelist ?? '');
            $this->is_enabled = $setting->is_enabled;
        }

        if ($user->hasRole('super_admin')) {
            $this->activeTab = request()->query('tab', 'api');
        }
    }

    public function saveApiSettings(): void
    {
        $user = Auth::user();
        abort_unless($user->hasRole('super_admin'), 403);

        $this->validate([
            'campus_name' => ['required', 'string', 'max:160'],
            'mode' => ['required', 'in:mock,live'],
            'base_url' => ['required', 'url', 'max:255'],
            'bearer_token' => ['nullable', 'string', 'max:500'],
            'timeout_seconds' => ['required', 'integer', 'min:1', 'max:30'],
            'ip_whitelist' => ['nullable', 'string', 'max:1000'],
            'is_enabled' => ['boolean'],
        ]);

        $setting = ApiSetting::query()->first() ?? new ApiSetting;
        $data = [
            'campus_name' => trim($this->campus_name),
            'mode' => $this->mode,
            'base_url' => trim($this->base_url),
            'timeout_seconds' => $this->timeout_seconds,
            'ip_whitelist' => trim($this->ip_whitelist) ?: null,
            'is_enabled' => $this->is_enabled,
            'updated_by_id' => $user->id,
        ];

        if (trim($this->bearer_token) !== '') {
            $data['bearer_token'] = trim($this->bearer_token);
        }

        $setting->fill($data)->save();
        $this->bearer_token = '';

        session()->flash('status_message', 'Konfigurasi API kampus berhasil diperbarui.');
    }

    public function render()
    {
        $user = Auth::user();
        $activities = Activity::query()
            ->with('causer')
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.system-settings', [
            'isSuperAdmin' => $user->hasRole('super_admin'),
            'activities' => $activities,
        ]);
    }
}
