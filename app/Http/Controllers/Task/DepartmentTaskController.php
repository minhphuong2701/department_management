<?php

namespace App\Http\Controllers\Task;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Task\AcceptDepartmentTaskRequest;
use App\Http\Requests\Task\StoreDepartmentTaskRequest;
use App\Models\DepartmentTask;
use App\Services\Task\DepartmentTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DepartmentTaskController extends Controller
{
    public function __construct(
        private readonly DepartmentTaskService $departmentTaskService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DepartmentTask::class);

        $user = $request->user();
        $query = DepartmentTask::query()
            ->with(['creator', 'acceptor'])
            ->latest('created_at');

        if ($user->hasRole(RoleCode::MANAGER) && Schema::hasTable('departments') && Schema::hasTable('employees')) {
            $departmentIds = DB::table('departments')
                ->join('employees', 'departments.manager_employee_id', '=', 'employees.id')
                ->where('employees.user_id', $user->id)
                ->pluck('departments.id');

            $query->whereIn('department_id', $departmentIds);
        } elseif ($user->hasRole(RoleCode::MANAGER)) {
            $query->whereRaw('1 = 0');
        }

        $tasks = $query->paginate(15)->withQueryString();

        return view('department-tasks.index', compact('tasks'));
    }

    public function create(): View
    {
        Gate::authorize('create', DepartmentTask::class);

        $departments = Schema::hasTable('departments')
            ? DB::table('departments')
                ->when(Schema::hasColumn('departments', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->orderBy('name')
                ->get()
            : collect();

        return view('department-tasks.create', compact('departments'));
    }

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

    public function show(DepartmentTask $departmentTask): View
    {
        Gate::authorize('view', $departmentTask);

        $departmentTask->load([
            'creator',
            'acceptor',
            'reports.submitter',
            'reports.reviewer',
            'histories.actor',
        ]);

        return view('department-tasks.show', compact('departmentTask'));
    }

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
