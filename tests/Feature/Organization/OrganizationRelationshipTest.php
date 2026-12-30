<?php

namespace Tests\Feature\Organization;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class OrganizationRelationshipTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_org_05_to_10_and_22_eloquent_relationships_and_tv3_tv4_join_compatibility(): void
    {
        $posHead = Position::query()->create(['code' => 'CV-TP', 'name' => 'Trưởng phòng']);
        $posStaff = Position::query()->create(['code' => 'CV-NV', 'name' => 'Nhân viên']);

        // ORG-10: department without manager handled safely
        $dept = Department::query()->create(['code' => 'PB-KT', 'name' => 'Phòng Kỹ thuật']);
        $this->assertNull($dept->manager_employee_id);
        $this->assertNull($dept->manager);

        $managerUser = User::factory()->manager()->mustChangePassword(false)->create();
        $staffUser = User::factory()->employee()->mustChangePassword(false)->create();

        $managerEmployee = Employee::query()->create([
            'user_id' => $managerUser->id,
            'employee_code' => 'NV-MGR-01',
            'full_name' => 'Nguyễn Trưởng Phòng',
            'work_email' => 'mgr@workvia.local',
            'department_id' => $dept->id,
            'position_id' => $posHead->id,
        ]);

        $staffEmployee = Employee::query()->create([
            'user_id' => $staffUser->id,
            'employee_code' => 'NV-STF-01',
            'full_name' => 'Trần Nhân Viên',
            'work_email' => 'stf@workvia.local',
            'department_id' => $dept->id,
            'position_id' => $posStaff->id,
        ]);

        $dept->update(['manager_employee_id' => $managerEmployee->id]);
        $dept->refresh();

        // ORG-05, 06, 07, 08, 09
        $this->assertSame($dept->id, $staffEmployee->department->id);
        $this->assertSame($posStaff->id, $staffEmployee->position->id);
        $this->assertSame($staffUser->id, $staffEmployee->user->id);
        $this->assertSame($staffEmployee->id, $staffUser->employee->id);
        $this->assertCount(2, $dept->employees);
        $this->assertSame($managerEmployee->id, $dept->manager->id);
        $this->assertCount(1, $posHead->employees);

        // ORG-22: TV3 DepartmentTaskPolicy & TV4 TaskSeeder query compatibility
        $isAppointedManager = DB::table('departments')
            ->join('employees', 'departments.manager_employee_id', '=', 'employees.id')
            ->where('departments.id', $dept->id)
            ->where('employees.user_id', $managerUser->id)
            ->exists();
        $this->assertTrue($isAppointedManager);
    }

    public function test_org_18_admin_and_director_work_without_employee_profile(): void
    {
        $admin = User::factory()->admin()->mustChangePassword(false)->create();
        $director = User::factory()->director()->mustChangePassword(false)->create();

        $this->assertNull($admin->employee);
        $this->assertNull($director->employee);

        $this->actingAsActiveUser($admin)->get(route('home'))->assertOk();
        $this->actingAsActiveUser($director)->get(route('home'))->assertOk();
    }
}
