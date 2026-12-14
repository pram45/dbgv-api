<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seed RBAC: roles, permissions, role_permissions, dan user superadmin awal.
 * Idempoten — aman dijalankan ulang (updateOrCreate / sync).
 */
class RbacSeeder extends Seeder
{
    /** resource => daftar action (selaras dengan script_database_clean.sql) */
    private const RESOURCES = [
        'influencer' => ['create', 'read', 'update', 'delete'],
        'account'    => ['create', 'read', 'update', 'delete'],
        'tier'       => ['create', 'read', 'update', 'delete'],
        'category'   => ['create', 'read', 'update', 'delete'],
        'user'       => ['create', 'read', 'update', 'delete'],
        'role'       => ['create', 'read', 'update', 'delete'],
    ];

    /** role => [deskripsi, aturan permission] */
    private const ROLES = [
        'super_admin' => ['Akses penuh termasuk tambah/hapus akses user (kelola user & role)', '*'],
        'admin'       => ['Kelola data KOL termasuk delete data; tanpa kelola user/role', 'data_full'],
        'user'        => ['Input, update, view data; tidak boleh delete', 'data_no_delete'],
    ];

    public function run(): void
    {
        // 1. Permissions: {resource}.{action}
        foreach (self::RESOURCES as $resource => $actions) {
            foreach ($actions as $action) {
                Permission::updateOrCreate(
                    ['permission_code' => "{$resource}.{$action}"],
                    [
                        'resource'    => $resource,
                        'action'      => $action,
                        'description' => ucfirst($action).' '.$resource,
                    ]
                );
            }
        }

        // 2. Roles + permission-nya
        foreach (self::ROLES as $name => [$description, $rule]) {
            $role = Role::updateOrCreate(['role_name' => $name], ['description' => $description]);
            $role->permissions()->sync($this->permissionIdsFor($rule));
        }

        // 3. User superadmin awal (mengganti placeholder hash dari SQL jika belum diganti)
        $superAdmin = Role::where('role_name', 'super_admin')->firstOrFail();

        User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'role_id'       => $superAdmin->id,
                'email'         => 'admin@dbgv.local',
                'password_hash' => Hash::make('Admin12345!'),
                'nama_lengkap'  => 'Super Admin',
                'is_active'     => true,
            ]
        );
    }

    /** Tentukan daftar id permission sesuai aturan role. */
    private function permissionIdsFor(string $rule): array
    {
        $all = Permission::query();

        $ids = match ($rule) {
            '*'              => $all->pluck('id'),
            'data_full'      => $all->whereIn('resource', ['influencer', 'account', 'tier', 'category'])->pluck('id'),
            'data_no_delete' => $all->whereIn('resource', ['influencer', 'account', 'tier', 'category'])
                                    ->whereIn('action', ['create', 'read', 'update'])
                                    ->pluck('id'),
            default          => collect(),
        };

        return $ids->all();
    }
}
