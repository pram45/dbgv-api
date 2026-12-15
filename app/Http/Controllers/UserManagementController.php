<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman Users (web): kelola akun + role, data asli dari tabel users.
 * Akses mengikuti RBAC user.* (super_admin selalu lolos, sama seperti
 * middleware EnsurePermission di API).
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeUser($request, 'read');

        $status = $request->query('status', 'active');
        $q = trim((string) $request->query('q', ''));
        $roleId = $request->query('role_id');

        $users = User::query()
            ->with('role')
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%");
            }))
            ->when($roleId, fn ($query) => $query->where('role_id', $roleId))
            ->orderBy('username')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(),
            'status' => $status,
            'q' => $q,
            'roleId' => $roleId,
            'counts' => [
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
            ],
            'canManage' => $this->canUser($request, 'update'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUser($request, 'create');

        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'nama_lengkap' => ['nullable', 'string', 'max:150'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'nama_lengkap' => $data['nama_lengkap'] ?? $data['username'],
            'role_id' => $data['role_id'],
            'password_hash' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return redirect()->route('users.preview')
            ->with('success', "User {$data['username']} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUser($request, 'update');

        $data = $request->validate([
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'nama_lengkap' => ['nullable', 'string', 'max:150'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($user->id === $request->user()->id && ! $data['is_active']) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        if ($this->isLastActiveSuperAdmin($user)
            && ((int) $data['role_id'] !== $user->role_id || ! $data['is_active'])) {
            return back()->with('error', 'Tidak bisa mengubah/menonaktifkan super_admin aktif terakhir.');
        }

        $user->fill([
            'email' => $data['email'],
            'nama_lengkap' => $data['nama_lengkap'] ?? $user->nama_lengkap,
            'role_id' => $data['role_id'],
            'is_active' => $data['is_active'],
        ]);

        if (! empty($data['password'])) {
            $user->password_hash = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('users.preview')
            ->with('success', "User {$user->username} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeUser($request, 'delete');

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        if ($this->isLastActiveSuperAdmin($user)) {
            return back()->with('error', 'Tidak bisa menghapus super_admin aktif terakhir.');
        }

        $username = $user->username;
        $user->delete(); // soft delete

        return redirect()->route('users.preview')
            ->with('success', "User {$username} berhasil dihapus.");
    }

    private function isLastActiveSuperAdmin(User $user): bool
    {
        if ($user->role?->role_name !== 'super_admin' || ! $user->is_active) {
            return false;
        }

        return User::where('is_active', true)
            ->whereHas('role', fn ($query) => $query->where('role_name', 'super_admin'))
            ->count() <= 1;
    }

    private function canUser(Request $request, string $action): bool
    {
        $actor = $request->user();

        return $actor->role?->role_name === 'super_admin'
            || $actor->hasPermission("user.{$action}");
    }

    private function authorizeUser(Request $request, string $action): void
    {
        abort_unless($this->canUser($request, $action), 403, 'Tidak punya izin mengelola user.');
    }
}
