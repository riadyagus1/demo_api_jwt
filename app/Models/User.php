<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'token_version' => 'integer',
        ];
    }

    public function createdTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'user_id');
    }

    public function approvedTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class, 'approved_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    #[Scope]
    protected function admins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin);
    }

    #[Scope]
    protected function staff(Builder $query): Builder
    {
        return $query->where('role', UserRole::Staff);
    }

    /**
     * Batalkan semua token yang sudah terbit untuk pengguna ini.
     */
    public function revokeTokens(): void
    {
        $this->increment('token_version');
    }

    /**
     * Identifier yang akan di-encode ke dalam klaim JWT `sub`.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * Custom claims yang di-embed dalam payload JWT.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => $this->role instanceof UserRole ? $this->role->value : $this->role,
            'name' => $this->name,
            'email' => $this->email,
            'tv' => (int) $this->token_version,
        ];
    }
}
