<?php

namespace App\Models;

use App\Enums\RoleCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'manager_employee_id', 'is_active'])]
class Department extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Lọc các phòng ban đủ điều kiện nhận nhiệm vụ cấp phòng ban:
     * phòng ban đang hoạt động, đã bổ nhiệm Trưởng phòng active thuộc đúng phòng ban
     * và tài khoản liên kết đang hoạt động mang vai trò MANAGER (BR-01, FR-19, FR-20).
     *
     * @param  Builder<Department>  $query
     * @return Builder<Department>
     */
    public function scopeEligibleForTaskAssignment(Builder $query): Builder
    {
        return $query
            ->where('departments.is_active', true)
            ->whereNotNull('departments.manager_employee_id')
            ->whereHas('manager', static function (Builder $employeeQuery): void {
                $employeeQuery
                    ->whereColumn('employees.department_id', 'departments.id')
                    ->where('employees.is_active', true)
                    ->whereHas('user', static function (Builder $userQuery): void {
                        $userQuery
                            ->where('users.is_active', true)
                            ->whereHas('role', static function (Builder $roleQuery): void {
                                $roleQuery->where('roles.code', RoleCode::MANAGER->value);
                            });
                    });
            });
    }

    /**
     * Hồ sơ nhân viên đang giữ chức Trưởng phòng của phòng ban.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_employee_id');
    }

    /**
     * Danh sách nhân viên thuộc phòng ban.
     *
     * @return HasMany<Employee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'department_id');
    }
}
