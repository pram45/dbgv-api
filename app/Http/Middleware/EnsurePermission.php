<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cek permission user untuk suatu resource + action.
 * Pakai: ->middleware('perm:influencer,create')
 * super_admin otomatis lolos semua.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $resource, string $action): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Belum terautentikasi'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun tidak aktif'], 403);
        }

        if ($user->role?->role_name === 'super_admin') {
            return $next($request);
        }

        if (! $user->hasPermission("{$resource}.{$action}")) {
            return response()->json([
                'message' => "Tidak punya izin {$resource}.{$action}",
            ], 403);
        }

        return $next($request);
    }
}
