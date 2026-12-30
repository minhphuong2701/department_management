<?php

namespace App\Models;

use App\Enums\RoleCode;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['username', 'password'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * Default attribute values aligned with ERD01.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'must_change_password' => true,
        'session_version' => 1,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'session_version' => 'integer',
        ];
    }

    /**
     * Workvia uses session_version invalidation without a remember_token column (ERD01).
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    public function roleCode(): ?RoleCode
    {
        $role = $this->relationLoaded('role') ? $this->getRelation('role') : $this->role;

        if (! ($role instanceof Role)) {
            return null;
        }

        $rawCode = $role->getRawOriginal('code');

        return is_string($rawCode) ? RoleCode::tryFrom($rawCode) : null;
    }

    public function hasRole(RoleCode $role): bool
    {
        return $this->roleCode() === $role;
    }

    public function hasAnyRole(RoleCode ...$roles): bool
    {
        $currentRole = $this->roleCode();

        return $currentRole instanceof RoleCode && in_array($currentRole, $roles, true);
    }
}
