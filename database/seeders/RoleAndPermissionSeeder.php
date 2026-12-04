<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'submissions.create.skripsi',
            'submissions.create.jurnal',
            'submissions.upload_on_behalf',
            'submissions.validate',
            'documents.read.authenticated',
            'documents.read.staff_only',
            'certificates.download',
            'admin.api_settings',
            'admin.audit_logs.view',
            'admin.users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $mahasiswa = Role::findOrCreate('mahasiswa', 'web');
        $mahasiswa->syncPermissions([
            'submissions.create.skripsi',
            'documents.read.authenticated',
            'certificates.download',
        ]);

        $dosen = Role::findOrCreate('dosen', 'web');
        $dosen->syncPermissions([
            'submissions.create.jurnal',
            'documents.read.authenticated',
        ]);

        $petugas = Role::findOrCreate('petugas_perpus', 'web');
        $petugas->syncPermissions([
            'submissions.create.skripsi',
            'submissions.create.jurnal',
            'submissions.upload_on_behalf',
            'submissions.validate',
            'documents.read.authenticated',
            'documents.read.staff_only',
            'certificates.download',
            'admin.audit_logs.view',
        ]);

        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $superAdmin->syncPermissions($permissions);
    }
}
