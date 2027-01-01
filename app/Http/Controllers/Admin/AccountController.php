<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountIndexRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Hiển thị, tìm kiếm và lọc danh sách tài khoản hệ thống.
     */
    public function index(AccountIndexRequest $request): View|RedirectResponse
    {
        // Lấy dữ liệu tìm kiếm và lọc đã được AccountIndexRequest xác thực.
        $validated = $request->validated();

        $keyword = trim($validated['keyword'] ?? '');

        // Xác định người dùng có đang áp dụng bộ lọc hay không (bao gồm cả trạng thái status = 0).
        $hasFilters = $keyword !== ''
            || isset($validated['role_id'])
            || isset($validated['department_id'])
            || isset($validated['status']);

        // Khởi tạo truy vấn và tải sẵn các quan hệ cần thiết để tránh lỗi N+1 query.
        $query = User::query()
            ->with(['role', 'employee.department']);

        // Tìm kiếm theo tài khoản và thông tin nhân viên.
        if ($keyword !== '') {
            // Escape các ký tự đặc biệt của LIKE bằng ký tự thoát tường minh '!' để tìm nguyên văn trên cả MySQL và SQLite.
            $escapedKeyword = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
            $likePattern = "%{$escapedKeyword}%";

            $query->where(function (Builder $query) use ($likePattern): void {
                $query->whereRaw("username LIKE ? ESCAPE '!'", [$likePattern])
                    ->orWhereHas('employee', function (Builder $employeeQuery) use ($likePattern): void {
                        $employeeQuery
                            ->whereRaw("full_name LIKE ? ESCAPE '!'", [$likePattern])
                            ->orWhereRaw("employee_code LIKE ? ESCAPE '!'", [$likePattern])
                            ->orWhereRaw("work_email LIKE ? ESCAPE '!'", [$likePattern]);
                    });
            });
        }

        // Lọc theo vai trò hệ thống.
        $query->when($validated['role_id'] ?? null, function (Builder $query, $roleId): void {
            $query->where('role_id', $roleId);
        });

        // Lọc theo phòng ban.
        $query->when($validated['department_id'] ?? null, function (Builder $query, $departmentId): void {
            $query->whereHas('employee', function (Builder $employeeQuery) use ($departmentId): void {
                $employeeQuery->where('department_id', $departmentId);
            });
        });

        // Lọc theo trạng thái tài khoản, bao gồm cả giá trị 0 (đã khóa).
        if (isset($validated['status'])) {
            $query->where('is_active', (bool) $validated['status']);
        }

        // Sắp xếp, phân trang và giữ điều kiện tìm kiếm.
        $accounts = $query
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Chuyển về trang cuối hợp lệ nếu tham số page vượt quá tổng số trang thực tế, tránh vòng lặp redirect.
        if ($accounts->currentPage() > $accounts->lastPage()) {
            $queryParams = $request->except('page');

            if ($accounts->lastPage() > 1) {
                $queryParams['page'] = $accounts->lastPage();
            }

            return redirect()->route('admin.accounts.index', $queryParams);
        }

        // Dữ liệu phục vụ bộ lọc.
        $roles = Role::query()
            ->orderBy('id')
            ->get(['id', 'name']);

        $departments = Department::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'roles' => $roles,
            'departments' => $departments,
            'hasFilters' => $hasFilters,
        ]);
    }
}
