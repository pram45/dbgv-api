<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Halaman Profile (web): info akun sendiri (read-only) + ganti password.
 * Perubahan nama/email/role lewat halaman Users oleh admin.
 */
class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('role');

        return view('profile.index', [
            'user' => $user,
            'initials' => $this->initials($user->nama_lengkap ?: $user->username),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password_hash)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        $user->password_hash = Hash::make($data['password']);
        $user->save();

        return redirect()->route('profile.preview')
            ->with('success', 'Password berhasil diganti.');
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'GV';
    }
}
