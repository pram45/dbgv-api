<?php

namespace Tests\Feature;

use App\Models\Influencer;
use App\Models\MasterCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Uji aturan bisnis + RBAC pada API DBGV.
 * Jalan di MySQL (skema pakai CHECK/ENUM/trigger/view yang tidak ada di SQLite).
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $roleName): User
    {
        $role = Role::firstOrCreate(['role_name' => $roleName]);
        $role->permissions()->sync(
            Permission::where(fn ($q) => match ($roleName) {
                // super_admin lewat cek role_name di EnsurePermission, permission tidak dipakai.
                'super_admin' => $q,
                // admin: full CRUD data (influencer, account, tier, category); tanpa user/role.
                'admin'       => $q->whereIn('resource', ['influencer', 'account', 'tier', 'category']),
                // user: create/read/update data; tanpa delete & tanpa user/role.
                'user'        => $q->whereIn('resource', ['influencer', 'account', 'tier', 'category'])
                                   ->whereIn('action', ['create', 'read', 'update']),
                default       => $q->where('action', 'read'),
            })->pluck('id')->all()
        );

        return User::create([
            'role_id'       => $role->id,
            'username'      => "u_{$roleName}",
            'password_hash' => Hash::make('secret123'),
            'is_active'     => true,
        ]);
    }

    private function seedPermissions(): void
    {
        foreach (['influencer', 'account', 'tier', 'category', 'region', 'user', 'role'] as $resource) {
            foreach (['create', 'read', 'update', 'delete'] as $action) {
                Permission::firstOrCreate(
                    ['permission_code' => "{$resource}.{$action}"],
                    ['resource' => $resource, 'action' => $action]
                );
            }
        }
    }

    public function test_login_mengembalikan_token(): void
    {
        $this->seedPermissions();
        $this->makeUser('super_admin');

        $this->postJson('/api/auth/login', ['username' => 'u_super_admin', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'username', 'role', 'permissions']]);
    }

    public function test_login_password_salah_ditolak(): void
    {
        $this->seedPermissions();
        $this->makeUser('super_admin');

        $this->postJson('/api/auth/login', ['username' => 'u_super_admin', 'password' => 'salah'])
            ->assertStatus(422);
    }

    public function test_akses_tanpa_token_ditolak(): void
    {
        $this->getJson('/api/influencers')->assertStatus(401);
    }

    /**
     * Regresi: tanpa header Accept: application/json, Laravel 13 sempat
     * melempar RouteNotFoundException dari route('login') sehingga balasannya
     * 500, bukan 401.
     */
    public function test_tanpa_accept_json_tetap_401_bukan_500(): void
    {
        $this->withHeaders(['Accept' => '*/*'])
            ->get('/api/influencers')
            ->assertStatus(401);
    }

    public function test_login_dibatasi_setelah_lima_percobaan(): void
    {
        $payload = ['username' => 'throttle_probe', 'password' => 'salah'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', $payload)->assertStatus(422);
        }

        $this->postJson('/api/auth/login', $payload)->assertStatus(429);
    }

    public function test_viewer_hanya_bisa_membaca(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('viewer');

        $this->actingAs($user)->getJson('/api/influencers')->assertOk();

        $this->actingAs($user)->postJson('/api/influencers', ['nama' => 'X'])
            ->assertStatus(403);
    }

    public function test_user_tidak_bisa_menghapus_influencer(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('user');
        $influencer = Influencer::create(['nama' => 'Test User Role']);

        $this->actingAs($user)
            ->deleteJson("/api/influencers/{$influencer->id}")
            ->assertStatus(403);
    }

    public function test_super_admin_bisa_membuat_influencer(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $this->actingAs($user)
            ->postJson('/api/influencers', ['nama' => 'Alya Putri', 'gender' => 'P'])
            ->assertStatus(201)
            ->assertJsonPath('data.nama', 'Alya Putri');
    }

    public function test_kategori_maksimal_dua_tingkat(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $main = MasterCategory::create(['name' => 'Beauty']);
        $sub  = MasterCategory::create(['name' => 'Skincare', 'parent_id' => $main->id]);

        // Induk = subkategori -> ditolak (akan jadi tingkat 3).
        $this->actingAs($user)
            ->postJson('/api/categories', ['name' => 'Serum', 'parent_id' => $sub->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_main_category_beranak_tidak_bisa_jadi_subkategori(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $beauty = MasterCategory::create(['name' => 'Beauty']);
        MasterCategory::create(['name' => 'Skincare', 'parent_id' => $beauty->id]);
        $food = MasterCategory::create(['name' => 'Food']);

        $this->actingAs($user)
            ->putJson("/api/categories/{$beauty->id}", ['parent_id' => $food->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_kategori_yang_dipakai_tidak_bisa_dihapus(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $category = MasterCategory::create(['name' => 'Beauty']);
        $influencer = Influencer::create(['nama' => 'Alya']);
        $influencer->categoriesForPlatform('instagram')
            ->syncWithPivotValues([$category->id], ['platform' => 'instagram']);

        $this->actingAs($user)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(409);
    }

    public function test_tier_dihitung_otomatis_dari_followers_lewat_trigger(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $influencer = Influencer::create(['nama' => 'Fajar']);

        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/tiktok", [
                'username'  => 'fajarjalan',
                'followers' => 342000,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.tier.name', 'Macro');

        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/instagram", [
                'username'  => 'fajar_ig',
                'followers' => 1_200_000,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.tier.name', 'Mega');

        // Pastikan tabel data_x bekerja lewat endpoint /x dan alias /twitter.
        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/x", [
                'username'  => 'fajar_x',
                'followers' => 50_000,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.tier.name', 'Micro');
    }

    public function test_er_diluar_rentang_ditolak(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');
        $influencer = Influencer::create(['nama' => 'Dimas']);

        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/instagram", [
                'username'  => 'dimaseats',
                'followers' => 215000,
                'er'        => 150,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('er');
    }

    public function test_username_platform_duplikat_ditolak(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');
        $influencer = Influencer::create(['nama' => 'Citra']);

        $payload = ['username' => 'citradaily', 'followers' => 46700];

        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/instagram", $payload)
            ->assertStatus(201);

        $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/instagram", $payload)
            ->assertStatus(409);
    }

    public function test_influencer_soft_delete_tidak_muncul_di_list(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $influencer = Influencer::create(['nama' => 'Salsa Nabila']);

        $this->actingAs($user)
            ->deleteJson("/api/influencers/{$influencer->id}")
            ->assertOk();

        $this->assertSoftDeleted('influencers', ['id' => $influencer->id]);
        $this->actingAs($user)->getJson('/api/influencers')->assertJsonPath('total', 0);
    }

    public function test_admin_bisa_mengelola_akun_platform(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('admin');

        $influencer = Influencer::create(['nama' => 'Admin Test']);

        // Permission di route = account.*
        $buat = $this->actingAs($user)
            ->postJson("/api/influencers/{$influencer->id}/tiktok", [
                'username'  => 'admin_test_tk',
                'followers' => 5_000,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.tier.name', 'Nano');

        $accountId = $buat->json('data.id');

        $this->actingAs($user)
            ->putJson("/api/influencers/{$influencer->id}/tiktok/{$accountId}", [
                'followers' => 600_000,
            ])
            ->assertOk()
            ->assertJsonPath('data.tier.name', 'Macro');

        $this->actingAs($user)
            ->deleteJson("/api/influencers/{$influencer->id}/tiktok/{$accountId}")
            ->assertOk();
    }

    public function test_filter_tier_tanpa_platform_mencari_semua_platform(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $ig = Influencer::create(['nama' => 'Hanya Instagram']);
        $ig->instagram()->create(['username' => 'tier_ig', 'followers' => 2_000_000]);

        $tt = Influencer::create(['nama' => 'Hanya TikTok']);
        $tt->tiktok()->create(['username' => 'tier_tt', 'followers' => 1_500_000]);

        // Influencer tanpa akun platform tidak boleh ikut.
        Influencer::create(['nama' => 'Tanpa Akun']);

        // ?tier=Mega tanpa ?platform= harus mencari ke semua platform.
        $hasil = $this->actingAs($user)
            ->getJson('/api/influencers?tier=Mega')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $hasil->assertJsonPath('data.0.nama', 'Hanya TikTok');
        $hasil->assertJsonPath('data.1.nama', 'Hanya Instagram');
    }

    public function test_filter_tier_dengan_platform_kombinasi_dan(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $a = Influencer::create(['nama' => 'IG Mega TT Kecil']);
        $a->instagram()->create(['username' => 'komb_ig', 'followers' => 2_000_000]);
        $a->tiktok()->create(['username' => 'komb_tt', 'followers' => 5_000]);

        $b = Influencer::create(['nama' => 'TT Mega']);
        $b->tiktok()->create(['username' => 'komb_tt2', 'followers' => 2_000_000]);

        // Kombinasi platform + tier = DAN: IG yang Meganya.
        $this->actingAs($user)
            ->getJson('/api/influencers?platform=instagram&tier=Mega')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nama', 'IG Mega TT Kecil');

        // IG + Nano: si Komb tidak ada (IG-nya Mega), hasil 0.
        $this->actingAs($user)
            ->getJson('/api/influencers?platform=instagram&tier=Nano')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_create_influencer_dengan_kategori_induk_beranak_ditolak(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $main = MasterCategory::create(['name' => 'Beauty']);
        MasterCategory::create(['name' => 'Skincare', 'parent_id' => $main->id]);

        $this->actingAs($user)
            ->postJson('/api/influencers', [
                'nama'       => 'Kategori Induk',
                'categories' => [$main->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('categories');
    }

    public function test_filter_tier_tidak_sah_ditolak(): void
    {
        $this->seedPermissions();
        $user = $this->makeUser('super_admin');

        $this->actingAs($user)
            ->getJson('/api/influencers?tier=TidakAda')
            ->assertStatus(422)
            ->assertJsonValidationErrors('tier');
    }
}
