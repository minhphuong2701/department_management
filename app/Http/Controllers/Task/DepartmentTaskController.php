<?php

namespace App\Http\Controllers\Task;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AcceptDepartmentTaskRequest;
use App\Http\Requests\Task\StoreDepartmentTaskRequest;
use App\Models\Department;
use App\Models\DepartmentTask;
use App\Services\Task\DepartmentTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepartmentTaskController extends Controller
{
    public function __construct(
        private readonly DepartmentTaskService $departmentTaskService,
    ) {}

    /**
     * Hiển thị danh sách nhiệm vụ phòng ban theo phạm vi quyền (Director xem tất cả, Manager xem phòng ban mình).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DepartmentTask::class);

        $user = $request->user();
        $query = DepartmentTask::query()
            ->with(['department', 'creator', 'acceptor'])
            ->latest('created_at');

        if ($user->hasRole(RoleCode::MANAGER)) {
            $departmentIds = Department::query()
                ->join('employees', 'departments.manager_employee_id', '=', 'employees.id')
                ->where('departments.is_active', true)
                ->whereColumn('employees.department_id', 'departments.id')
                ->where('employees.user_id', $user->id)
                ->where('employees.is_active', true)
                ->pluck('departments.id');

            $query->whereIn('department_id', $departmentIds);
        }

        $tasks = $query->paginate(15)->withQueryString();

        return view('department-tasks.index', compact('tasks'));
    }

    /**
     * Hiển thị biểu mẫu giao nhiệm vụ phòng ban mới cho Giám đốc (FR-19).
     */
    public function create(): View
    {
        Gate::authorize('create', DepartmentTask::class);

        $departments = Department::query()
            ->eligibleForTaskAssignment()
            ->orderBy('name')
            ->get();

        return view('department-tasks.create', compact('departments'));
    }

    /**
     * Lưu nhiệm vụ phòng ban mới ở trạng thái chờ tiếp nhận (FR-19).
     */
    public function store(StoreDepartmentTaskRequest $request): RedirectResponse
    {
        $task = $this->departmentTaskService->createTask(
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route('department-tasks.show', $task)
            ->with('success', 'Đã giao nhiệm vụ phòng ban thành công.');
    }

    /**
     * Hiển thị chi tiết nhiệm vụ phòng ban kèm lịch sử thao tác.
     */
    public function show(DepartmentTask $departmentTask): View
    {
        Gate::authorize('view', $departmentTask);

        $departmentTask->load([
            'department.manager.user',
            'creator',
            'acceptor',
            'reports.submitter',
            'reports.reviewer',
            'histories.actor',
        ]);

        return view('department-tasks.show', compact('departmentTask'));
    }

    /**
     * Xác nhận tiếp nhận nhiệm vụ phòng ban bắt buộc của Trưởng phòng (FR-20, BR-10).
     */
    public function accept(AcceptDepartmentTaskRequest $request, DepartmentTask $departmentTask): RedirectResponse
    {
        $this->departmentTaskService->acceptTask(
            $departmentTask,
            $request->user(),
            $request->validated('acceptance_note'),
        );

        return redirect()
            ->route('department-tasks.show', $departmentTask)
            ->with('success', 'Đã xác nhận tiếp nhận nhiệm vụ phòng ban.');
    }
}
