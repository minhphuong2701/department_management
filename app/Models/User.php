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
     * Workvia quản lý thu hồi phiên bằng session_version, không dùng cột remember_token (ERD01).
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * Vai trò hệ thống được gán cho tài khoản.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Hồ sơ nhân viên gắn với tài khoản (quan hệ 1:0..1, ADMIN/DIRECTOR có thể không có).
     *
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    /**
     * Danh sách nhật ký thao tác hệ thống do tài khoản này thực hiện.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    /**
     * Lấy mã vai trò (RoleCode) của tài khoản một cách an toàn.
     */
    public function roleCode(): ?RoleCode
    {
        $role = $this->relationLoaded('role') ? $this->getRelation('role') : $this->role;

        if (! ($role instanceof Role)) {
            return null;
        }

        $rawCode = $role->getRawOriginal('code');

        return is_string($rawCode) ? RoleCode::tryFrom($rawCode) : null;
    }

    /**
     * Kiểm tra tài khoản có đúng vai trò được chỉ định hay không.
     */
    public function hasRole(RoleCode $role): bool
    {
        return $this->roleCode() === $role;
    }

    /**
     * Kiểm tra tài khoản có thuộc một trong các vai trò được chỉ định hay không.
     */
    public function hasAnyRole(RoleCode ...$roles): bool
    {
        $currentRole = $this->roleCode();

        return $currentRole instanceof RoleCode && in_array($currentRole, $roles, true);
    }
}
