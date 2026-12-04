<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-blue-950">Pengaturan API & Audit Log</h1>

        <div class="flex items-center gap-2">
            @if ($isSuperAdmin)
                <button type="button" wire:click="$set('activeTab', 'api')" class="px-3.5 py-1.5 rounded text-sm font-medium cursor-pointer {{ $activeTab === 'api' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-300 text-slate-700' }}">
                    Konfigurasi API
                </button>
            @endif
            <button type="button" wire:click="$set('activeTab', 'audit')" class="px-3.5 py-1.5 rounded text-sm font-medium cursor-pointer {{ $activeTab === 'audit' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-300 text-slate-700' }}">
                Audit Log
            </button>
        </div>
    </div>

    @if ($isSuperAdmin && $activeTab === 'api')
        <div class="bg-white border border-slate-200 rounded-lg p-6 max-w-2xl">
            <h2 class="text-base font-semibold text-blue-900 mb-4">Konfigurasi API Kampus</h2>

            <form wire:submit.prevent="saveApiSettings" class="space-y-4">
                <div>
                    <label for="campus_name">Nama Kampus</label>
                    <input id="campus_name" type="text" wire:model="campus_name">
                    @error('campus_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="mode">Mode Integrasi</label>
                        <select id="mode" wire:model="mode">
                            <option value="mock">Simulasi Lokal (Mock)</option>
                            <option value="live">API Kampus Aktif (Live)</option>
                        </select>
                        @error('mode') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="timeout_seconds">Timeout (Detik)</label>
                        <input id="timeout_seconds" type="number" wire:model="timeout_seconds">
                        @error('timeout_seconds') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="base_url">Base URL Endpoint</label>
                    <input id="base_url" type="url" wire:model="base_url">
                    @error('base_url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="bearer_token">Bearer Token Baru</label>
                    <input id="bearer_token" type="password" wire:model="bearer_token">
                    @error('bearer_token') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ip_whitelist">Daftar IP Whitelist</label>
                    <textarea id="ip_whitelist" rows="2" wire:model="ip_whitelist"></textarea>
                    @error('ip_whitelist') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input id="is_enabled" type="checkbox" wire:model="is_enabled" class="!w-auto">
                    <label for="is_enabled" class="!mb-0 font-normal text-sm text-slate-700">Aktifkan sinkronisasi API</label>
                </div>

                <div class="pt-2">
                    <button type="submit" class="px-5 py-2 rounded bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium cursor-pointer">
                        Simpan Konfigurasi
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-base font-semibold text-blue-900">Rekam Jejak Aktivitas (Audit Trail)</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3 font-medium">Waktu</th>
                            <th class="px-5 py-3 font-medium">Aktor</th>
                            <th class="px-5 py-3 font-medium">Aktivitas</th>
                            <th class="px-5 py-3 font-medium">Objek</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $activity->created_at?->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-5 py-3 text-slate-800">
                                    {{ $activity->causer?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-5 py-3 text-slate-800">
                                    {{ $activity->description }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500">
                                    {{ class_basename((string) $activity->subject_type) }} #{{ $activity->subject_id }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada catatan aktivitas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <div class="px-5 py-3 border-t border-slate-200">
                    {{ $activities->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
