<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => User::with('role')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'username'      => ['required', 'string', 'max:100', 'unique:users,username'],
            'email'         => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password'      => ['required', 'string', 'min:6', 'max:72'],
            'nama_lengkap'  => ['nullable', 'string', 'max:150'],
            'role_id'       => ['required', 'integer', 'exists:roles,id'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'username'      => $data['username'],
            'email'         => $data['email'] ?? null,
            'password_hash' => Hash::make($data['password']),
            'nama_lengkap'  => $data['nama_lengkap'] ?? null,
            'role_id'       => $data['role_id'],
            'is_active'     => $data['is_active'] ?? true,
        ]);

        return response()->json(['data' => $user->fresh('role')], 201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'username'     => ['sometimes', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email'        => ['sometimes', 'nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password'     => ['sometimes', 'string', 'min:6', 'max:72'],
            'nama_lengkap' => ['sometimes', 'nullable', 'string', 'max:150'],
            'role_id'      => ['sometimes', 'integer', 'exists:roles,id'],
            'is_active'    => ['sometimes', 'boolean'],
        ]);

        if (isset($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
            unset($data['password']);
        }

        $user->update($data);

        return response()->json(['data' => $user->fresh('role')]);
    }

    public function destroy(User $user)
    {
        // Soft delete: token lama otomatis tidak berlaku lagi saat user diaktifkan ulang.
        $user->delete();

        return response()->json(['message' => 'User dihapus']);
    }

    /** Daftar role untuk dropdown di UI manajemen user. */
    public function roles()
    {
        return response()->json([
            'data' => Role::orderBy('role_name')->get(),
        ]);
    }
}
