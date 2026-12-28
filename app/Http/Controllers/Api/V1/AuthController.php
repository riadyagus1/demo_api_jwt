<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Traits\ApiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;

class AuthController extends Controller
{
    use ApiResponder;

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->credentials();

        try {
            $token = auth('api')->attempt($credentials);
        } catch (JWTException $e) {
            return $this->errorResponse('Tidak dapat membuat token saat ini.', 500);
        }

        if (! $token) {
            // Samakan waktu respons agar email terdaftar tidak dapat ditebak.
            if (! auth('api')->getLastAttempted()) {
                Hash::make($credentials['password']);
            }

            return $this->errorResponse('Email atau password salah.', 401);
        }

        $user = auth('api')->user();

        if (! $user->is_active) {
            auth('api')->logout();

            return $this->errorResponse('Akun dinonaktifkan. Hubungi administrator.', 403);
        }

        return $this->respondWithToken($token, 'Login berhasil.');
    }

    public function me(): JsonResponse
    {
        return $this->successResponse(
            new UserResource(auth('api')->user()),
            'Profil pengguna.'
        );
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = auth('api')->refresh();
            // Token lama sudah dicabut, jadi guard harus memakai token baru.
            auth('api')->setToken($token);
        } catch (TokenExpiredException $e) {
            return $this->errorResponse('Refresh token sudah kedaluwarsa, silakan login kembali.', 401);
        } catch (TokenInvalidException $e) {
            return $this->errorResponse('Token tidak valid.', 401);
        } catch (JWTException $e) {
            return $this->errorResponse('Gagal memperbarui token.', 401);
        }

        $user = auth('api')->user();

        if (! $user || auth('api')->payload()->get('tv') !== (int) $user->token_version) {
            auth('api')->logout();

            return $this->errorResponse('Sesi tidak berlaku lagi. Silakan login kembali.', 401);
        }

        if (! $user->is_active) {
            auth('api')->logout();

            return $this->errorResponse('Akun dinonaktifkan. Hubungi administrator.', 403);
        }

        return $this->respondWithToken($token, 'Token diperbarui.');
    }

    public function logout(): JsonResponse
    {
        try {
            auth('api')->logout();
        } catch (JWTException $e) {
            return $this->errorResponse('Gagal logout.', 500);
        }

        return $this->successResponse(null, 'Logout berhasil.');
    }

    protected function respondWithToken(string $token, string $message): JsonResponse
    {
        return $this->successResponse([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'user' => new UserResource(auth('api')->user()),
        ], $message);
    }
}
