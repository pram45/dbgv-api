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
 *
 * Desain kanonis (keputusan 14 Des 2026): permission platform_data/region/
 * category/influencer/user, role super_admin/admin/editor/viewer.
 * Selaras dengan middleware perm:* di routes/api.php dan seed_rbac.sql.
 * DB hasil import dump lama: jalankan database/sql/rbac_cleanup_20261214.sql
 * setelah seeder ini untuk membuang permission account/tier/role + role user.
 */
class RbacSeeder extends Seeder
{
    /** resource => daftar action */
    private const RESOURCES = [
        'influencer'    => ['create', 'read', 'update', 'delete'],
        'platform_data' => ['create', 'read', 'update', 'delete'],
        'category'      => ['create', 'read', 'update', 'delete'],
        'region'        => ['create', 'read', 'update', 'delete'],
        'user'          => ['create', 'read', 'update', 'delete'],
    ];

    /** role => [deskripsi, aturan permission] */
    private const ROLES = [
        'super_admin' => ['Akses penuh termasuk kelola user', '*'],
        'admin'       => ['Kelola semua data KOL; tanpa kelola user', 'all_except_user'],
        'editor'      => ['Baca semua; tambah/ubah influencer & akun platform', 'editor'],
        'viewer'      => ['Hanya baca', 'read_only'],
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
            '*'               => $all->whereIn('resource', array_keys(self::RESOURCES))->pluck('id'),
            'all_except_user' => $all->whereIn('resource', ['influencer', 'platform_data', 'category', 'region'])->pluck('id'),
            'editor'          => $all->whereIn('resource', array_keys(self::RESOURCES))
                                    ->where(function ($q) {
                                        $q->where('action', 'read')
                                          ->orWhere(function ($q2) {
                                              $q2->whereIn('resource', ['influencer', 'platform_data'])
                                                 ->whereIn('action', ['create', 'update']);
                                          });
                                    })->pluck('id'),
            'read_only'       => $all->whereIn('resource', array_keys(self::RESOURCES))
                                    ->where('action', 'read')->pluck('id'),
            default           => collect(),
        };

        return $ids->all();
    }
}
