<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seed RBAC: roles, permissions, role_permissions, dan user admin.
 * Idempoten — aman dijalankan ulang (updateOrCreate / sync).
 */
class RbacSeeder extends Seeder
{
    /** resource => daftar action */
    private const RESOURCES = [
        'influencer'    => ['create', 'read', 'update', 'delete'],
        'category'      => ['create', 'read', 'update', 'delete'],
        'region'        => ['create', 'read', 'update', 'delete'],
        'platform_data' => ['create', 'read', 'update', 'delete'],
        'user'          => ['create', 'read', 'update', 'delete'],
    ];

    /** role => [deskripsi, aturan permission] */
    private const ROLES = [
        'super_admin' => ['Akses penuh termasuk manajemen user & role', '*'],
        'admin'       => ['Kelola data influencer, kategori, dan wilayah', 'all_except_user'],
        'editor'      => ['Input dan ubah data influencer', 'editor'],
        'viewer'      => ['Hanya melihat data', 'read_only'],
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
                        'description' => ucfirst($action).' '.str_replace('_', ' ', $resource),
                    ]
                );
            }
        }

        // 2. Roles + permission-nya
        foreach (self::ROLES as $name => [$description, $rule]) {
            $role = Role::updateOrCreate(['role_name' => $name], ['description' => $description]);
            $role->permissions()->sync($this->permissionIdsFor($rule));
        }

        // 3. User admin awal
        $superAdmin = Role::where('role_name', 'super_admin')->firstOrFail();

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'role_id'      => $superAdmin->id,
                'email'        => 'admin@dbgv.test',
                'password_hash'=> Hash::make('Admin12345!'),
                'nama_lengkap' => 'Administrator',
                'is_active'    => true,
            ]
        );
    }

    /** Tentukan daftar id permission sesuai aturan role. */
    private function permissionIdsFor(string $rule): array
    {
        $all = Permission::query();

        $ids = match ($rule) {
            '*'               => $all->pluck('id'),
            'all_except_user' => $all->where('resource', '!=', 'user')->pluck('id'),
            'editor'          => $all->where(fn ($q) => $q
                                    ->where('action', 'read')
                                    ->orWhere(fn ($w) => $w
                                        ->whereIn('action', ['create', 'update'])
                                        ->whereIn('resource', ['influencer', 'platform_data']))
                                )->pluck('id'),
            'read_only'       => $all->where('action', 'read')->pluck('id'),
            default           => collect(),
        };

        return $ids->all();
    }
}
