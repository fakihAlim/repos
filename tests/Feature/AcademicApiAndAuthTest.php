<?php

namespace Tests\Feature;

use App\Models\ApiSetting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AcademicApiAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_live_api_login_syncs_snapshot_and_caches_profile(): void
    {
        ApiSetting::query()->create([
            'campus_name' => 'Universitas Nusantara',
            'mode' => 'live',
            'base_url' => 'https://api.kampus.test/v1',
            'bearer_token' => 'secret-token',
            'timeout_seconds' => 3,
            'is_enabled' => true,
        ]);

        Http::fake([
            'https://api.kampus.test/v1/auth/login' => Http::response([
                'data' => [
                    'nim_nidn' => '22010099',
                    'name' => 'Budi Santoso',
                    'email' => '22010099@student.kampus.ac.id',
                    'user_type' => 'mahasiswa',
                    'prodi' => 'Teknik Elektro',
                    'fakultas' => 'Fakultas Teknik',
                    'angkatan' => 2022,
                ],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'identifier' => '22010099',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('nim_nidn', '22010099')->first();
        $this->assertNotNull($user);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertTrue($user->hasRole('mahasiswa'));
        $this->assertNotNull(Cache::get('academic:profile:22010099'));
    }

    public function test_login_falls_back_to_local_snapshot_when_campus_api_is_down(): void
    {
        ApiSetting::query()->create([
            'campus_name' => 'Universitas Nusantara',
            'mode' => 'live',
            'base_url' => 'https://api.kampus.test/v1',
            'bearer_token' => 'secret-token',
            'timeout_seconds' => 2,
            'is_enabled' => true,
        ]);

        $user = User::query()->create([
            'nim_nidn' => '21051099',
            'name' => 'Snapshot User',
            'email' => '21051099@student.kampus.ac.id',
            'password' => 'fallback-pass',
            'user_type' => 'mahasiswa',
            'is_active' => true,
        ]);
        $user->assignRole('mahasiswa');

        Http::fake([
            'https://api.kampus.test/v1/auth/login' => Http::response([], 503),
        ]);

        $response = $this->post('/login', [
            'identifier' => '21051099',
            'password' => 'fallback-pass',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Wrong password still rejected during fallback
        $this->post('/logout');
        $badResponse = $this->post('/login', [
            'identifier' => '21051099',
            'password' => 'wrong-pass',
        ]);
        $badResponse->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }
}
