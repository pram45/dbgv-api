<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Tabel `users` dari skema DBGV (bukan tabel bawaan Laravel).
 * Password disimpan di kolom `password_hash`.
 */
class User extends Authenticatable
{
    use HasApiTokens, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'role_id', 'username', 'email', 'password_hash',
        'nama_lengkap', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'is_active'     => 'boolean',
        'last_login_at' => 'datetime',
    ];

    /** Laravel membaca password dari kolom ini saat autentikasi. */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Permission efektif user, lewat role -> role_permissions. */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions',
            'role_id',
            'permission_id',
            'role_id',
            'id'
        );
    }

    public function hasPermission(string $code): bool
    {
        return $this->permissions()->where('permission_code', $code)->exists();
    }
}
