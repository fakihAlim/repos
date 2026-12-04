<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\ApiSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AcademicApiService
{
    public function authenticate(string $identifier, string $password): ?User
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return null;
        }

        // Local staff / super_admin authenticate directly against local credentials.
        $localUser = User::query()
            ->where('nim_nidn', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($localUser && $localUser->hasAnyRole(['petugas_perpus', 'super_admin'])) {
            if (! $localUser->is_active || empty($localUser->password)) {
                return null;
            }

            return Hash::check($password, $localUser->password) ? $localUser : null;
        }

        $setting = $this->getSetting();

        if (! $setting['is_enabled']) {
            return $this->authenticateFromLocalSnapshot($localUser, $password);
        }

        if ($setting['mode'] === 'mock') {
            return $this->authenticateMock($identifier, $password, $localUser);
        }

        try {
            $response = Http::withToken((string) $setting['token'])
                ->acceptJson()
                ->timeout((int) $setting['timeout'])
                ->retry(2, 200, throw: false)
                ->post(rtrim($setting['base_url'], '/').'/auth/login', [
                    'identifier' => $identifier,
                    'password' => $password,
                ]);

            if ($response->successful()) {
                $payload = $response->json('data') ?? $response->json();
                if (! is_array($payload) || empty($payload['nim_nidn'])) {
                    return null;
                }

                return $this->upsertSnapshot($payload, $password);
            }

            if ($response->status() === 401 || $response->status() === 422) {
                return null;
            }

            Log::warning('Academic API returned unexpected status during login.', [
                'status' => $response->status(),
                'identifier' => $identifier,
            ]);

            return $this->authenticateFromLocalSnapshot($localUser, $password);
        } catch (ConnectionException|Throwable $e) {
            Log::warning('Academic API unavailable during login, falling back to local snapshot.', [
                'identifier' => $identifier,
                'error' => $e->getMessage(),
            ]);

            return $this->authenticateFromLocalSnapshot($localUser, $password);
        }
    }

    public function findPersonByIdentifier(string $nimNidn): ?User
    {
        $nimNidn = trim($nimNidn);
        if ($nimNidn === '') {
            return null;
        }

        $cacheKey = $this->cacheKey($nimNidn);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ! empty($cached['nim_nidn'])) {
            return $this->upsertSnapshot($cached);
        }

        $setting = $this->getSetting();
        $localUser = User::query()->where('nim_nidn', $nimNidn)->first();

        if (! $setting['is_enabled']) {
            return $localUser;
        }

        if ($setting['mode'] === 'mock') {
            $mockRecord = $this->mockDirectory()[$nimNidn] ?? null;

            return $mockRecord ? $this->upsertSnapshot($mockRecord) : $localUser;
        }

        try {
            $response = Http::withToken((string) $setting['token'])
                ->acceptJson()
                ->timeout((int) $setting['timeout'])
                ->retry(2, 200, throw: false)
                ->get(rtrim($setting['base_url'], '/').'/civitas/'.urlencode($nimNidn));

            if ($response->successful()) {
                $payload = $response->json('data') ?? $response->json();
                if (is_array($payload) && ! empty($payload['nim_nidn'])) {
                    return $this->upsertSnapshot($payload);
                }
            }

            return $localUser;
        } catch (Throwable $e) {
            Log::warning('Academic API lookup failed, using local snapshot.', [
                'nim_nidn' => $nimNidn,
                'error' => $e->getMessage(),
            ]);

            return $localUser;
        }
    }

    /**
     * Search civitas by exact NIM/NIDN (via API/mock) or partial name/NIM/email.
     *
     * @return Collection<int, User>
     */
    public function searchPeople(string $term, ?UserType $expectedType = null): Collection
    {
        $term = trim($term);
        if ($term === '') {
            return User::query()
                ->when($expectedType, fn ($q) => $q->where('user_type', $expectedType->value))
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(25)
                ->get();
        }

        $exact = $this->findPersonByIdentifier($term);
        if ($exact && ($expectedType === null || $exact->user_type === $expectedType)) {
            return collect([$exact]);
        }

        $setting = $this->getSetting();
        if ($setting['is_enabled'] && $setting['mode'] === 'mock') {
            $needle = mb_strtolower($term);
            foreach ($this->mockDirectory() as $record) {
                if ($expectedType !== null && ($record['user_type'] ?? '') !== $expectedType->value) {
                    continue;
                }
                $haystack = mb_strtolower(($record['nim_nidn'] ?? '').' '.($record['name'] ?? '').' '.($record['email'] ?? ''));
                if (str_contains($haystack, $needle)) {
                    $this->upsertSnapshot($record);
                }
            }
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%';

        return User::query()
            ->when($expectedType, fn ($q) => $q->where('user_type', $expectedType->value))
            ->where('is_active', true)
            ->where(function ($q) use ($like): void {
                $q->where('nim_nidn', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->orderBy('name')
            ->limit(15)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function upsertSnapshot(array $payload, ?string $plainPassword = null): User
    {
        $nimNidn = (string) $payload['nim_nidn'];
        $userType = UserType::tryFrom((string) ($payload['user_type'] ?? 'mahasiswa')) ?? UserType::Mahasiswa;

        $attributes = [
            'nim_nidn' => $nimNidn,
            'name' => (string) ($payload['name'] ?? $nimNidn),
            'email' => (string) ($payload['email'] ?? "{$nimNidn}@kampus.ac.id"),
            'user_type' => $userType,
            'prodi' => $payload['prodi'] ?? null,
            'fakultas' => $payload['fakultas'] ?? null,
            'angkatan' => isset($payload['angkatan']) ? (int) $payload['angkatan'] : null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
            'api_synced_at' => now(),
        ];

        if ($plainPassword !== null) {
            $attributes['password'] = Hash::make($plainPassword);
        }

        $user = User::query()->where('nim_nidn', $nimNidn)->first()
            ?? User::query()->where('email', $attributes['email'])->first();

        if ($user) {
            $user->fill($attributes)->save();
        } else {
            $user = User::query()->create($attributes);
        }

        if (! $user->hasAnyRole(['petugas_perpus', 'super_admin'])) {
            $roleName = $userType === UserType::Dosen ? 'dosen' : 'mahasiswa';
            $user->syncRoles([$roleName]);
        }

        Cache::put(
            $this->cacheKey($nimNidn),
            [
                'nim_nidn' => $user->nim_nidn,
                'name' => $user->name,
                'email' => $user->email,
                'user_type' => $user->user_type->value,
                'prodi' => $user->prodi,
                'fakultas' => $user->fakultas,
                'angkatan' => $user->angkatan,
                'is_active' => $user->is_active,
            ],
            config('repository.academic_api.cache_ttl_seconds', 86400)
        );

        return $user;
    }

    private function authenticateMock(string $identifier, string $password, ?User $localUser): ?User
    {
        $record = $this->mockDirectory()[$identifier] ?? null;

        if ($record && $password === ($record['password'] ?? 'password123')) {
            return $this->upsertSnapshot($record, $password);
        }

        return $this->authenticateFromLocalSnapshot($localUser, $password);
    }

    private function authenticateFromLocalSnapshot(?User $localUser, string $password): ?User
    {
        if (! $localUser || ! $localUser->is_active || empty($localUser->password)) {
            return null;
        }

        return Hash::check($password, $localUser->password) ? $localUser : null;
    }

    /**
     * @return array{mode: string, base_url: string, token: string, timeout: int, is_enabled: bool}
     */
    private function getSetting(): array
    {
        $record = ApiSetting::query()->first();

        if ($record) {
            return [
                'mode' => $record->mode,
                'base_url' => $record->base_url,
                'token' => (string) ($record->bearer_token ?? ''),
                'timeout' => max(1, (int) $record->timeout_seconds),
                'is_enabled' => (bool) $record->is_enabled,
            ];
        }

        return [
            'mode' => (string) config('repository.academic_api.mode', 'mock'),
            'base_url' => (string) config('repository.academic_api.base_url'),
            'token' => (string) config('repository.academic_api.token', ''),
            'timeout' => (int) config('repository.academic_api.timeout', 5),
            'is_enabled' => true,
        ];
    }

    private function cacheKey(string $nimNidn): string
    {
        return "academic:profile:{$nimNidn}";
    }

    /**
     * Simulated campus API directory for local development & testing.
     *
     * @return array<string, array<string, mixed>>
     */
    private function mockDirectory(): array
    {
        return [
            '2105101001' => [
                'nim_nidn' => '2105101001',
                'name' => 'Ahmad Fauzan',
                'email' => '2105101001@student.kampus.ac.id',
                'user_type' => 'mahasiswa',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2021,
                'password' => 'password123',
            ],
            '2105101002' => [
                'nim_nidn' => '2105101002',
                'name' => 'Siti Rahmawati',
                'email' => '2105101002@student.kampus.ac.id',
                'user_type' => 'mahasiswa',
                'prodi' => 'Sistem Informasi',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2021,
                'password' => 'password123',
            ],
            '2105101003' => [
                'nim_nidn' => '2105101003',
                'name' => 'Bagas Pratama',
                'email' => '2105101003@student.kampus.ac.id',
                'user_type' => 'mahasiswa',
                'prodi' => 'Teknik Elektro',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => 2021,
                'password' => 'password123',
            ],
            '2203102011' => [
                'nim_nidn' => '2203102011',
                'name' => 'Nadia Kusuma',
                'email' => '2203102011@student.kampus.ac.id',
                'user_type' => 'mahasiswa',
                'prodi' => 'Manajemen',
                'fakultas' => 'Fakultas Ekonomi dan Bisnis',
                'angkatan' => 2022,
                'password' => 'password123',
            ],
            '2204103005' => [
                'nim_nidn' => '2204103005',
                'name' => 'Rizky Hidayat',
                'email' => '2204103005@student.kampus.ac.id',
                'user_type' => 'mahasiswa',
                'prodi' => 'Ilmu Hukum',
                'fakultas' => 'Fakultas Hukum',
                'angkatan' => 2022,
                'password' => 'password123',
            ],
            '0015088502' => [
                'nim_nidn' => '0015088502',
                'name' => 'Dr. Ratna Sari, M.Kom.',
                'email' => '0015088502@dosen.kampus.ac.id',
                'user_type' => 'dosen',
                'prodi' => 'Teknik Informatika',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => null,
                'password' => 'password123',
            ],
            '0021047901' => [
                'nim_nidn' => '0021047901',
                'name' => 'Prof. Dr. Hendra Wijaya, M.T.',
                'email' => '0021047901@dosen.kampus.ac.id',
                'user_type' => 'dosen',
                'prodi' => 'Teknik Elektro',
                'fakultas' => 'Fakultas Teknik',
                'angkatan' => null,
                'password' => 'password123',
            ],
            '0009118803' => [
                'nim_nidn' => '0009118803',
                'name' => 'Dewi Anggraini, S.E., M.M.',
                'email' => '0009118803@dosen.kampus.ac.id',
                'user_type' => 'dosen',
                'prodi' => 'Manajemen',
                'fakultas' => 'Fakultas Ekonomi dan Bisnis',
                'angkatan' => null,
                'password' => 'password123',
            ],
        ];
    }
}
