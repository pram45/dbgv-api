<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required_without:email', 'string'],
            'email'    => ['required_without:username', 'email'],
            'password' => ['required', 'string'],
        ]);

        $field = isset($data['email']) ? 'email' : 'username';
        $user = User::where($field, $data[$field])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'username' => ['Kredensial tidak cocok.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun tidak aktif'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'token' => $user->createToken('api')->plainTextToken,
            'user'  => $this->payload($user),
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->payload($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    /** Profil user + role + daftar permission efektif. */
    private function payload(User $user): array
    {
        $user->loadMissing('role');

        return [
            'id'           => $user->id,
            'username'     => $user->username,
            'email'        => $user->email,
            'nama_lengkap' => $user->nama_lengkap,
            'is_active'    => $user->is_active,
            'role'         => $user->role?->role_name,
            'permissions'  => $user->permissions()->pluck('permission_code')->all(),
        ];
    }
}
