<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithAuthenticatedUsers;
use Tests\TestCase;

class AccountListingTest extends TestCase
{
    use InteractsWithAuthenticatedUsers;
    use RefreshDatabase;

    // =========================================================================
    // NHÓM 1: AUTHENTICATION & AUTHORIZATION (TC01 – TC08)
    // =========================================================================

    /**
     * TC01: ADMIN đang hoạt động truy cập danh sách tài khoản nhận HTTP 200, đúng view và đủ dữ liệu.
     */
    public function test_tc01_active_admin_can_view_account_listing_with_required_view_data(): void
    {
        $admin = $this->createAdminUser(['username' => 'admin.tc01']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index'));

        $response->assertOk()
            ->assertViewIs('admin.accounts.index')
            ->assertViewHasAll(['accounts', 'roles', 'departments', 'hasFilters']);

        $this->assertInstanceOf(LengthAwarePaginator::class, $response->viewData('accounts'));
        $this->assertContains($admin->id, $this->paginatorAccountIds($response));
    }

    /**
     * TC02: Khách chưa đăng nhập (Guest) truy cập danh sách tài khoản bị chuyển hướng về trang đăng nhập.
     */
    public function test_tc02_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.accounts.index'));

        $response->assertRedirect(route('login'));
    }

    /**
     * TC03–TC05: Các vai trò DIRECTOR, MANAGER và EMPLOYEE bị từ chối truy cập với HTTP 403.
     */
    #[DataProvider('nonAdminRoleProvider')]
    public function test_tc03_to_tc05_non_admin_roles_receive_403_forbidden(RoleCode $roleCode): void
    {
        $user = match ($roleCode) {
            RoleCode::DIRECTOR => User::factory()->director()->mustChangePassword(false)->create(),
            RoleCode::MANAGER => User::factory()->manager()->mustChangePassword(false)->create(),
            RoleCode::EMPLOYEE => User::factory()->employee()->mustChangePassword(false)->create(),
            default => User::factory()->employee()->mustChangePassword(false)->create(),
        };

        $response = $this->actingAsActiveUser($user)
            ->get(route('admin.accounts.index'));

        $response->assertForbidden();
    }

    /**
     * @return array<string, array{RoleCode}>
     */
    public static function nonAdminRoleProvider(): array
    {
        return [
            'TC03 director' => [RoleCode::DIRECTOR],
            'TC04 manager' => [RoleCode::MANAGER],
            'TC05 employee' => [RoleCode::EMPLOYEE],
        ];
    }

    /**
     * TC06: ADMIN bị khóa tài khoản (is_active = false) bị đăng xuất và chuyển về trang đăng nhập.
     */
    public function test_tc06_locked_admin_is_logged_out_and_redirected_to_login(): void
    {
        $lockedAdmin = User::factory()->admin()->inactive()->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($lockedAdmin)
            ->get(route('admin.accounts.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * TC07: ADMIN có session_version không khớp máy chủ bị thu hồi phiên và chuyển về trang đăng nhập.
     */
    public function test_tc07_admin_with_mismatched_session_version_is_logged_out_and_redirected_to_login(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)
            ->withSession([
                AuthenticationService::SESSION_VERSION_KEY => $admin->session_version + 1,
            ])
            ->get(route('admin.accounts.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * TC08: ADMIN chưa đổi mật khẩu tạm (must_change_password = true) bị chuyển sang trang đổi mật khẩu.
     */
    public function test_tc08_admin_with_temporary_password_is_redirected_to_password_edit(): void
    {
        $adminWithTempPass = User::factory()->admin()->mustChangePassword(true)->create();

        $response = $this->actingAsActiveUser($adminWithTempPass)
            ->get(route('admin.accounts.index'));

        $response->assertRedirect(route('password.edit'));
    }

    // =========================================================================
    // NHÓM 2: SEARCH (TC09 – TC15)
    // =========================================================================

    /**
     * TC09: Tìm kiếm theo username chỉ trả về tài khoản khớp.
     */
    public function test_tc09_search_by_username_matches_expected_account_only(): void
    {
        $admin = $this->createAdminUser(['username' => 'admin.search']);
        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'target.alpha']);
        $other = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'other.beta']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'target.alpha']));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$target->id], $ids);
        $this->assertNotContains($other->id, $ids);
        $this->assertTrue($response->viewData('hasFilters'));
    }

    /**
     * TC10: Tìm kiếm theo họ tên nhân viên chỉ trả về tài khoản liên kết hồ sơ tương ứng.
     */
    public function test_tc10_search_by_employee_full_name_matches_expected_account_only(): void
    {
        $admin = $this->createAdminUser();
        $dept = $this->createDepartment('PB-S10', 'Phòng Kỹ thuật');
        $pos = $this->createPosition('CV-S10', 'Chuyên viên');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.fullname']);
        $other = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.other10']);

        $this->createEmployeeProfile($target, $dept, $pos, ['full_name' => 'Pham Minh Khang']);
        $this->createEmployeeProfile($other, $dept, $pos, ['full_name' => 'Le Quoc Bao']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'Minh Khang']));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC11: Tìm kiếm theo mã nhân viên chỉ trả về tài khoản khớp mã nhân viên.
     */
    public function test_tc11_search_by_employee_code_matches_expected_account_only(): void
    {
        $admin = $this->createAdminUser();
        $dept = $this->createDepartment('PB-S11', 'Phòng Kinh doanh');
        $pos = $this->createPosition('CV-S11', 'Chuyên viên');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.code11']);
        $other = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.other11']);

        $this->createEmployeeProfile($target, $dept, $pos, ['employee_code' => 'EMP-9876']);
        $this->createEmployeeProfile($other, $dept, $pos, ['employee_code' => 'EMP-1111']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'EMP-9876']));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC12: Tìm kiếm theo email công việc chỉ trả về tài khoản khớp email.
     */
    public function test_tc12_search_by_work_email_matches_expected_account_only(): void
    {
        $admin = $this->createAdminUser();
        $dept = $this->createDepartment('PB-S12', 'Phòng Nhân sự');
        $pos = $this->createPosition('CV-S12', 'Chuyên viên');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.mail12']);
        $other = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.other12']);

        $this->createEmployeeProfile($target, $dept, $pos, ['work_email' => 'unique.target@workvia.test']);
        $this->createEmployeeProfile($other, $dept, $pos, ['work_email' => 'someone.else@workvia.test']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'unique.target@workvia.test']));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC13: Tìm kiếm từ khóa tiếng Việt có dấu trả về chính xác nhân viên tương ứng.
     */
    public function test_tc13_search_by_vietnamese_accented_keyword_matches_expected_account_only(): void
    {
        $admin = $this->createAdminUser();
        $dept = $this->createDepartment('PB-S13', 'Phòng Tài chính');
        $pos = $this->createPosition('CV-S13', 'Kế toán');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.viet13']);
        $other = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.other13']);

        $this->createEmployeeProfile($target, $dept, $pos, ['full_name' => 'Đặng Thị Phương Thảo']);
        $this->createEmployeeProfile($other, $dept, $pos, ['full_name' => 'Nguyễn Văn Bình']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'Phương Thảo']));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC14: Từ khóa không khớp dữ liệu trả về danh sách rỗng và hiển thị Empty State kèm nút đặt lại bộ lọc.
     */
    public function test_tc14_unmatched_keyword_shows_filtered_empty_state_with_reset_link(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'khong_khop_bat_ky_ai_999']));

        $response->assertOk()
            ->assertSee('Không tìm thấy tài khoản phù hợp')
            ->assertSee('Hãy thử thay đổi từ khóa hoặc điều kiện lọc.')
            ->assertSee('Đặt lại bộ lọc')
            ->assertDontSee('Chưa có tài khoản');

        $this->assertSame([], $this->paginatorAccountIds($response));
        $this->assertTrue($response->viewData('hasFilters'));
    }

    /**
     * TC15: Các ký tự đặc biệt của LIKE (%, _, !, \) được tìm theo nghĩa nguyên văn nhờ ESCAPE '!'.
     */
    #[DataProvider('likeSpecialCharacterProvider')]
    public function test_tc15_like_special_characters_are_treated_as_literals(
        string $keyword,
        string $matchingFullName,
    ): void {
        $admin = $this->createAdminUser(['username' => 'admin.like']);
        $dept = $this->createDepartment('PB-LIKE', 'Phòng Kiểm thử');
        $pos = $this->createPosition('CV-LIKE', 'Chuyên viên');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.special']);
        $decoy = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'nv.normal']);

        $this->createEmployeeProfile($target, $dept, $pos, ['full_name' => $matchingFullName]);
        $this->createEmployeeProfile($decoy, $dept, $pos, ['full_name' => 'Nhân viên bình thường']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => $keyword]));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function likeSpecialCharacterProvider(): array
    {
        return [
            'percent sign %' => ['%', 'Báo cáo 100% hoàn thành'],
            'underscore _' => ['_', 'Nhân_viên_gạch_dưới'],
            'escape char !' => ['!', 'Thông báo khẩn!'],
            'backslash \\' => ['\\', 'Đường dẫn C:\\Workvia'],
        ];
    }

    // =========================================================================
    // NHÓM 3: FILTER (TC16 – TC24)
    // =========================================================================

    /**
     * TC16: Lọc theo role_id chỉ trả về các tài khoản thuộc vai trò được chọn.
     */
    public function test_tc16_filter_by_role_id_returns_only_accounts_with_that_role(): void
    {
        $admin = $this->createAdminUser();
        $director = User::factory()->director()->mustChangePassword(false)->create();
        $employee = User::factory()->employee()->mustChangePassword(false)->create();

        $directorRole = Role::query()->where('code', RoleCode::DIRECTOR->value)->firstOrFail();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['role_id' => $directorRole->id]));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$director->id], $ids);
        $this->assertNotContains($employee->id, $ids);
        $this->assertNotContains($admin->id, $ids);
    }

    /**
     * TC17: Lọc theo department_id chỉ trả về các tài khoản có hồ sơ thuộc phòng ban đó.
     */
    public function test_tc17_filter_by_department_id_returns_only_employees_in_that_department(): void
    {
        $admin = $this->createAdminUser();
        $deptA = $this->createDepartment('PB-F17A', 'Phòng Kỹ thuật');
        $deptB = $this->createDepartment('PB-F17B', 'Phòng Kinh doanh');
        $pos = $this->createPosition('CV-F17', 'Chuyên viên');

        $empA = User::factory()->employee()->mustChangePassword(false)->create();
        $empB = User::factory()->employee()->mustChangePassword(false)->create();

        $this->createEmployeeProfile($empA, $deptA, $pos);
        $this->createEmployeeProfile($empB, $deptB, $pos);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['department_id' => $deptA->id]));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$empA->id], $ids);
        $this->assertNotContains($empB->id, $ids);
        $this->assertNotContains($admin->id, $ids);
    }

    /**
     * TC18: Lọc status=1 chỉ trả về các tài khoản đang hoạt động.
     */
    public function test_tc18_filter_by_status_active_returns_only_active_accounts(): void
    {
        $admin = $this->createAdminUser();
        $activeUser = User::factory()->employee()->mustChangePassword(false)->create();
        $lockedUser = User::factory()->employee()->inactive()->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['status' => '1']));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertContains($admin->id, $ids);
        $this->assertContains($activeUser->id, $ids);
        $this->assertNotContains($lockedUser->id, $ids);
    }

    /**
     * TC19: Lọc status=0 không bị bỏ qua là falsy, chỉ trả về tài khoản bị khóa và bật hasFilters = true.
     */
    public function test_tc19_filter_by_status_zero_is_not_ignored_and_returns_only_locked_accounts(): void
    {
        $admin = $this->createAdminUser();
        $activeUser = User::factory()->employee()->mustChangePassword(false)->create();
        $lockedUser = User::factory()->employee()->inactive()->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['status' => '0']));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$lockedUser->id], $ids);
        $this->assertNotContains($activeUser->id, $ids);
        $this->assertNotContains($admin->id, $ids);
        $this->assertTrue($response->viewData('hasFilters'));
    }

    /**
     * TC20: Kết hợp keyword và role_id chỉ trả về tài khoản thỏa mãn cả hai điều kiện.
     */
    public function test_tc20_combined_keyword_and_role_id_filter(): void
    {
        $admin = $this->createAdminUser();
        $matchingManager = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'chung.manager']);
        $sameKeywordEmployee = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'chung.employee']);

        $managerRole = Role::query()->where('code', RoleCode::MANAGER->value)->firstOrFail();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', [
                'keyword' => 'chung.',
                'role_id' => $managerRole->id,
            ]));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$matchingManager->id], $ids);
        $this->assertNotContains($sameKeywordEmployee->id, $ids);
    }

    /**
     * TC21: Kết hợp keyword và department_id chỉ trả về tài khoản thuộc đúng phòng ban khớp từ khóa.
     */
    public function test_tc21_combined_keyword_and_department_id_filter(): void
    {
        $admin = $this->createAdminUser();
        $deptA = $this->createDepartment('PB-F21A', 'Phòng Kỹ thuật');
        $deptB = $this->createDepartment('PB-F21B', 'Phòng Kinh doanh');
        $pos = $this->createPosition('CV-F21', 'Chuyên viên');

        $target = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'team.a']);
        $otherDept = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'team.b']);

        $this->createEmployeeProfile($target, $deptA, $pos, ['full_name' => 'Nguyễn Hoàng Nam']);
        $this->createEmployeeProfile($otherDept, $deptB, $pos, ['full_name' => 'Nguyễn Hoàng Nam B']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', [
                'keyword' => 'Hoàng Nam',
                'department_id' => $deptA->id,
            ]));

        $response->assertOk();
        $this->assertSame([$target->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC22: Kết hợp đồng thời cả 4 điều kiện keyword, role_id, department_id và status.
     */
    public function test_tc22_combined_all_four_filters_keyword_role_department_status(): void
    {
        $admin = $this->createAdminUser();
        $deptA = $this->createDepartment('PB-F22A', 'Phòng Kỹ thuật');
        $deptB = $this->createDepartment('PB-F22B', 'Phòng Kinh doanh');
        $pos = $this->createPosition('CV-F22', 'Chuyên viên');

        $exactMatch = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'combo.target']);
        $wrongStatus = User::factory()->employee()->inactive()->mustChangePassword(false)->create(['username' => 'combo.locked']);
        $wrongRole = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'combo.mgr']);
        $wrongDept = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'combo.deptb']);

        $this->createEmployeeProfile($exactMatch, $deptA, $pos, ['full_name' => 'Trần Combo Chuẩn']);
        $this->createEmployeeProfile($wrongStatus, $deptA, $pos, ['full_name' => 'Trần Combo Khóa']);
        $this->createEmployeeProfile($wrongRole, $deptA, $pos, ['full_name' => 'Trần Combo Quản lý']);
        $this->createEmployeeProfile($wrongDept, $deptB, $pos, ['full_name' => 'Trần Combo Phòng B']);

        $employeeRole = Role::query()->where('code', RoleCode::EMPLOYEE->value)->firstOrFail();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', [
                'keyword' => 'Trần Combo',
                'role_id' => $employeeRole->id,
                'department_id' => $deptA->id,
                'status' => '1',
            ]));

        $response->assertOk();
        $this->assertSame([$exactMatch->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC23: Kiểm tra nhóm ngoặc OR của từ khóa không phá vỡ điều kiện AND của role_id và department_id.
     */
    public function test_tc23_search_or_conditions_are_grouped_properly_with_and_filters(): void
    {
        $admin = $this->createAdminUser();
        $deptA = $this->createDepartment('PB-F23A', 'Phòng A');
        $deptB = $this->createDepartment('PB-F23B', 'Phòng B');
        $pos = $this->createPosition('CV-F23', 'Chuyên viên');

        // Khớp keyword qua email nhân viên ở phòng A với vai trò EMPLOYEE
        $validMatch = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'u.valid23']);
        $this->createEmployeeProfile($validMatch, $deptA, $pos, ['work_email' => 'sharedkey@workvia.test']);

        // Khớp keyword qua username nhưng khác role (DIRECTOR, không có phòng)
        $leakByUsername = User::factory()->director()->mustChangePassword(false)->create(['username' => 'sharedkey.dir']);

        // Khớp keyword qua họ tên nhưng khác phòng (Phòng B)
        $leakByEmployee = User::factory()->employee()->mustChangePassword(false)->create(['username' => 'u.leak23']);
        $this->createEmployeeProfile($leakByEmployee, $deptB, $pos, ['full_name' => 'sharedkey ở phòng B']);

        $employeeRole = Role::query()->where('code', RoleCode::EMPLOYEE->value)->firstOrFail();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', [
                'keyword' => 'sharedkey',
                'role_id' => $employeeRole->id,
                'department_id' => $deptA->id,
            ]));

        $response->assertOk();
        $ids = $this->paginatorAccountIds($response);

        $this->assertSame([$validMatch->id], $ids);
        $this->assertNotContains($leakByUsername->id, $ids);
        $this->assertNotContains($leakByEmployee->id, $ids);
    }

    /**
     * TC24: Khi không truyền bộ lọc nào, hiển thị danh sách mặc định và hasFilters bằng false.
     */
    public function test_tc24_default_listing_without_filters_sets_has_filters_to_false(): void
    {
        $admin = $this->createAdminUser();
        $other = User::factory()->employee()->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index'));

        $response->assertOk();
        $this->assertFalse($response->viewData('hasFilters'));
        $this->assertEqualsCanonicalizing([$admin->id, $other->id], $this->paginatorAccountIds($response));
    }

    // =========================================================================
    // NHÓM 4: VALIDATION (TC25 – TC33)
    // =========================================================================

    /**
     * TC25: Từ khóa dài 101 ký tự vượt quá giới hạn max:100 bị từ chối với thông báo tiếng Việt.
     */
    public function test_tc25_keyword_exceeding_100_characters_fails_validation(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => str_repeat('a', 101)]));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'keyword' => 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.',
            ]);
    }

    /**
     * TC26: Từ khóa đúng 100 ký tự là hợp lệ và trả về HTTP 200.
     */
    public function test_tc26_keyword_with_exact_100_characters_passes_validation(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => str_repeat('a', 100)]));

        $response->assertOk()
            ->assertSessionHasNoErrors();
    }

    /**
     * TC27: Từ khóa truyền dưới dạng array bị chặn bởi validation và render trang đích an toàn không lỗi 500.
     */
    public function test_tc27_array_keyword_fails_validation_safely_without_500(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get('/admin/accounts?keyword[]=abc');

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'keyword' => 'Từ khóa tìm kiếm không hợp lệ.',
            ]);

        $this->actingAsActiveUser($admin)
            ->followingRedirects()
            ->get('/admin/accounts?keyword[]=abc')
            ->assertOk()
            ->assertSee('Từ khóa tìm kiếm không hợp lệ.');
    }

    /**
     * TC28: role_id không tồn tại trong bảng roles bị từ chối với thông báo tiếng Việt.
     */
    public function test_tc28_non_existent_role_id_fails_validation(): void
    {
        $admin = $this->createAdminUser();
        $nonExistentRoleId = ((int) Role::query()->max('id')) + 999;

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['role_id' => $nonExistentRoleId]));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'role_id' => 'Vai trò được chọn không tồn tại.',
            ]);
    }

    /**
     * TC29: role_id sai kiểu dữ liệu (chuỗi không phải số nguyên) bị từ chối.
     */
    public function test_tc29_non_integer_role_id_fails_validation(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['role_id' => 'abc']));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'role_id' => 'Mã vai trò không hợp lệ.',
            ]);
    }

    /**
     * TC30: department_id không tồn tại trong bảng departments bị từ chối với thông báo tiếng Việt.
     */
    public function test_tc30_non_existent_department_id_fails_validation(): void
    {
        $admin = $this->createAdminUser();
        $nonExistentDepartmentId = ((int) Department::query()->max('id')) + 999;

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['department_id' => $nonExistentDepartmentId]));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'department_id' => 'Phòng ban được chọn không tồn tại.',
            ]);
    }

    /**
     * TC31: department_id sai kiểu dữ liệu bị từ chối.
     */
    public function test_tc31_non_integer_department_id_fails_validation(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['department_id' => 'not-an-id']));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'department_id' => 'Mã phòng ban không hợp lệ.',
            ]);
    }

    /**
     * TC32: Giá trị status không thuộc tập boolean hợp lệ bị từ chối.
     */
    public function test_tc32_invalid_status_fails_validation(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['status' => 'active_invalid']));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'status' => 'Trạng thái tài khoản không hợp lệ.',
            ]);
    }

    /**
     * TC33: Truy cập URL tham số không hợp lệ khi KHÔNG có Referer vẫn redirect đúng admin.accounts.index nhờ RedirectToRoute.
     */
    public function test_tc33_invalid_query_without_referer_redirects_to_admin_accounts_index_with_vietnamese_messages(): void
    {
        $admin = $this->createAdminUser();
        $nonExistentRoleId = ((int) Role::query()->max('id')) + 500;

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', [
                'role_id' => $nonExistentRoleId,
                'status' => 'wrong',
            ]));

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors([
                'role_id' => 'Vai trò được chọn không tồn tại.',
                'status' => 'Trạng thái tài khoản không hợp lệ.',
            ]);
    }

    // =========================================================================
    // NHÓM 5: PAGINATION & DISPLAY (TC34 – TC41)
    // =========================================================================

    /**
     * TC34–TC35: Phân trang hiển thị đúng 10 bản ghi mỗi trang và không trùng lặp giữa trang 1 và trang 2.
     */
    public function test_tc34_and_tc35_pagination_displays_10_per_page_without_duplicate_records_across_pages(): void
    {
        $admin = $this->createAdminUser();
        User::factory()->employee()->count(14)->mustChangePassword(false)->create();

        $page1 = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['page' => 1]));
        $page2 = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['page' => 2]));

        $page1->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('Hiển thị');
        $page2->assertOk();

        $idsPage1 = $this->paginatorAccountIds($page1);
        $idsPage2 = $this->paginatorAccountIds($page2);

        $this->assertCount(10, $idsPage1);
        $this->assertCount(5, $idsPage2);
        $this->assertSame([], array_intersect($idsPage1, $idsPage2));
    }

    /**
     * TC36: Liên kết phân trang giữ nguyên query string bộ lọc hiện tại.
     */
    public function test_tc36_pagination_preserves_filter_query_string(): void
    {
        $admin = $this->createAdminUser();
        User::factory()->employee()->count(12)->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['status' => '1', 'page' => 1]));

        $response->assertOk();

        /** @var LengthAwarePaginator<int, User> $paginator */
        $paginator = $response->viewData('accounts');
        $nextPageUrl = $paginator->nextPageUrl();

        $this->assertNotNull($nextPageUrl);
        $this->assertStringContainsString('status=1', $nextPageUrl);
        $this->assertStringContainsString('page=2', $nextPageUrl);
    }

    /**
     * TC37: Truy cập số trang vượt quá trang cuối (page=99) chuyển về trang hợp lệ cuối cùng và giữ bộ lọc.
     */
    public function test_tc37_page_beyond_last_page_redirects_to_last_valid_page_preserving_filters(): void
    {
        $admin = $this->createAdminUser();
        User::factory()->employee()->count(12)->mustChangePassword(false)->create();

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['status' => '1', 'page' => 99]));

        $response->assertRedirect(route('admin.accounts.index', ['status' => '1', 'page' => 2]));

        $this->actingAsActiveUser($admin)
            ->get((string) $response->headers->get('Location'))
            ->assertOk();
    }

    /**
     * TC38: Tài khoản ADMIN và DIRECTOR chưa liên kết Employee hiển thị fallback an toàn, không lỗi null.
     */
    public function test_tc38_admin_and_director_without_employee_profile_render_fallback_safely(): void
    {
        $admin = $this->createAdminUser(['username' => 'admin.noemp']);
        $director = User::factory()->director()->mustChangePassword(false)->create(['username' => 'director.noemp']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'director.noemp']));

        $response->assertOk()
            ->assertSee('director.noemp')
            ->assertSee('Chưa liên kết hồ sơ')
            ->assertSee('—');

        $this->assertSame([$director->id], $this->paginatorAccountIds($response));
    }

    /**
     * TC39: Tài khoản hoạt động và tài khoản bị khóa hiển thị đúng nhãn và badge trạng thái tương ứng.
     */
    public function test_tc39_active_and_locked_accounts_display_correct_status_badges(): void
    {
        $admin = $this->createAdminUser(['username' => 'admin.badge']);
        $locked = User::factory()->employee()->inactive()->mustChangePassword(false)->create(['username' => 'user.locked39']);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index'));

        $response->assertOk()
            ->assertSee('admin.badge')
            ->assertSee('user.locked39')
            ->assertSee('bg-success-lt text-success', false)
            ->assertSee('Hoạt động')
            ->assertSee('bg-danger-lt text-danger', false)
            ->assertSee('Đã khóa');

        $this->assertContains($locked->id, $this->paginatorAccountIds($response));
    }

    /**
     * TC40: HTML trả về không được phép làm lộ password hash hay session_version nội bộ.
     */
    public function test_tc40_sensitive_authentication_data_is_never_rendered_in_html(): void
    {
        $admin = $this->createAdminUser(['username' => 'admin.sec40']);
        $target = User::factory()->employee()->mustChangePassword(false)->create([
            'username' => 'user.sec40',
            'session_version' => 778899,
        ]);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index'));

        $response->assertOk()
            ->assertDontSee((string) $admin->getRawOriginal('password'), false)
            ->assertDontSee((string) $target->getRawOriginal('password'), false)
            ->assertDontSee('778899');
    }

    /**
     * TC41: Bảng tài khoản hiển thị đầy đủ username, họ tên, vai trò, phòng ban, email công việc và trạng thái.
     */
    public function test_tc41_account_table_displays_all_required_business_columns(): void
    {
        $admin = $this->createAdminUser();
        $dept = $this->createDepartment('PB-D41', 'Phòng Phát triển Phần mềm');
        $pos = $this->createPosition('CV-D41', 'Kỹ sư phần mềm');
        $manager = User::factory()->manager()->mustChangePassword(false)->create(['username' => 'tp.phanmem']);

        $this->createEmployeeProfile($manager, $dept, $pos, [
            'employee_code' => 'NV-4100',
            'full_name' => 'Vũ Quang Huy',
            'work_email' => 'huy.vq@workvia.test',
        ]);

        $response = $this->actingAsActiveUser($admin)
            ->get(route('admin.accounts.index', ['keyword' => 'tp.phanmem']));

        $response->assertOk()
            ->assertSee('tp.phanmem')
            ->assertSee('Vũ Quang Huy')
            ->assertSee('Trưởng phòng')
            ->assertSee('Phòng Phát triển Phần mềm')
            ->assertSee('huy.vq@workvia.test')
            ->assertSee('Hoạt động');
    }

    // =========================================================================
    // HELPER NỘI BỘ TẠO DỮ LIỆU KIỂM THỬ ĐỘC LẬP
    // =========================================================================

    /**
     * Tạo tài khoản ADMIN đang hoạt động đã hoàn tất đổi mật khẩu tạm.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createAdminUser(array $overrides = []): User
    {
        return User::factory()
            ->admin()
            ->mustChangePassword(false)
            ->create($overrides);
    }

    private function createPosition(string $code, string $name): Position
    {
        return Position::query()->create([
            'code' => $code,
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function createDepartment(string $code, string $name, bool $isActive = true): Department
    {
        return Department::query()->create([
            'code' => $code,
            'name' => $name,
            'is_active' => $isActive,
        ]);
    }

    /**
     * Tạo hồ sơ nhân viên liên kết với tài khoản và phòng ban tương ứng.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createEmployeeProfile(
        User $user,
        Department $department,
        Position $position,
        array $overrides = [],
    ): Employee {
        static $sequence = 1;
        $code = sprintf('EMP-T%04d', $sequence++);

        return Employee::query()->create(array_merge([
            'user_id' => $user->id,
            'employee_code' => $code,
            'full_name' => 'Nhân viên '.$code,
            'work_email' => strtolower($code).'@workvia.test',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Trích xuất danh sách ID tài khoản hiện có trong paginator để tránh assertion sai do HTML vùng header/sidebar.
     *
     * @return list<int>
     */
    private function paginatorAccountIds(TestResponse $response): array
    {
        /** @var LengthAwarePaginator<int, User> $accounts */
        $accounts = $response->viewData('accounts');

        return $accounts->getCollection()
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
