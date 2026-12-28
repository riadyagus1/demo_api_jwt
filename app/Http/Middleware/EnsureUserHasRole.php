<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun dinonaktifkan. Hubungi administrator.',
            ], 403);
        }

        // Token yang terbit sebelum reset password membawa versi lama.
        if (JWTAuth::parseToken()->getPayload()->get('tv') !== (int) $user->token_version) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak berlaku lagi. Silakan login kembali.',
            ], 401);
        }

        $userRole = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

        if ($roles !== [] && ! in_array($userRole, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk aksi ini.',
            ], 403);
        }

        return $next($request);
    }
}
