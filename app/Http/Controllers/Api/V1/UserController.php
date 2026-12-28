<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ApiResponder;

    public function index(Request $request): JsonResponse
    {
        $query = User::query();

        if ($role = $request->string('role')->trim()->toString()) {
            $query->where('role', $role);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')->paginate((int) $request->integer('per_page', 15));

        return $this->successResponse([
            'items' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ], 'Daftar pengguna.');
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = $data['is_active'] ?? true;

        $user = User::create($data);

        return $this->successResponse(new UserResource($user), 'Pengguna berhasil ditambahkan.', 201);
    }

    public function show(User $user): JsonResponse
    {
        return $this->successResponse(new UserResource($user), 'Detail pengguna.');
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user->update($request->validated());

        return $this->successResponse(new UserResource($user->fresh()), 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->errorResponse('Anda tidak dapat menghapus akun sendiri.', 422);
        }

        $user->delete();

        return $this->successResponse(null, 'Pengguna berhasil dihapus.');
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return $this->errorResponse('Anda tidak dapat menonaktifkan akun sendiri.', 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $message = $user->is_active
            ? 'Akun pengguna diaktifkan.'
            : 'Akun pengguna dinonaktifkan.';

        return $this->successResponse(new UserResource($user->fresh()), $message);
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): JsonResponse
    {
        $user->update(['password' => Hash::make($request->string('password')->toString())]);
        $user->revokeTokens();

        return $this->successResponse(null, 'Password pengguna berhasil direset.');
    }
}
