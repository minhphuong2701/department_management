<?php

namespace Tests\Feature\Layout;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CommonLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Allow Blade layout tests to run cleanly on fresh clones without public/build/.
        $this->withoutVite();

        // Provide empty error bag for isolated Blade component rendering tests.
        View::share('errors', new ViewErrorBag);
    }

    public function test_main_layout_renders_safely_when_unauthenticated(): void
    {
        $html = view('layouts.app')->render();

        $this->assertStringContainsString('lang="vi"', $html);
        $this->assertStringContainsString(config('app.name', 'Workvia'), $html);
        $this->assertStringContainsString('workvia-logo.svg', $html);
        $this->assertStringNotContainsString('data-bs-theme="dark"', $html);
        $this->assertStringContainsString('Chưa đăng nhập', $html);
        $this->assertStringContainsString('Vui lòng đăng nhập để hiển thị menu theo vai trò.', $html);
        $this->assertStringNotContainsString('Quản lý tài khoản', $html);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $html);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $html);
        $this->assertStringNotContainsString('Báo cáo nhiệm vụ', $html);
        $this->assertStringNotContainsString('Quản trị viên', $html);
    }

    public function test_main_layout_renders_role_scoped_sidebar_for_authenticated_admin_and_employee(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_layout_test']);
        $this->actingAs($admin);

        $adminHtml = view('layouts.app')->render();
        $this->assertStringContainsString('admin_layout_test', $adminHtml);
        $this->assertStringContainsString('Quản trị viên', $adminHtml);
        $this->assertStringContainsString('Quản lý tài khoản', $adminHtml);
        $this->assertStringContainsString('Nhật ký hoạt động', $adminHtml);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $adminHtml);
        $this->assertStringNotContainsString('Báo cáo nhiệm vụ', $adminHtml);

        $employee = User::factory()->employee()->create(['username' => 'emp_layout_test']);
        $this->actingAs($employee);

        $employeeHtml = view('layouts.app')->render();
        $this->assertStringContainsString('emp_layout_test', $employeeHtml);
        $this->assertStringContainsString('Nhân viên', $employeeHtml);
        $this->assertStringContainsString('Việc của tôi', $employeeHtml);
        $this->assertStringNotContainsString('Nhiệm vụ phòng ban', $employeeHtml);
        $this->assertStringNotContainsString('Báo cáo nhiệm vụ', $employeeHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $employeeHtml);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $employeeHtml);
    }

    public function test_main_layout_renders_role_scoped_sidebar_for_director_and_manager(): void
    {
        $director = User::factory()->director()->create(['username' => 'director_layout_test']);
        $this->actingAs($director);

        $directorHtml = view('layouts.app')->render();
        $this->assertStringContainsString('director_layout_test', $directorHtml);
        $this->assertStringContainsString('Giám đốc', $directorHtml);
        $this->assertStringContainsString('Nhiệm vụ phòng ban', $directorHtml);
        $this->assertStringContainsString('Báo cáo nhiệm vụ', $directorHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $directorHtml);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $directorHtml);

        $manager = User::factory()->manager()->create(['username' => 'manager_layout_test']);
        $this->actingAs($manager);

        $managerHtml = view('layouts.app')->render();
        $this->assertStringContainsString('manager_layout_test', $managerHtml);
        $this->assertStringContainsString('Trưởng phòng', $managerHtml);
        $this->assertStringContainsString('Nhiệm vụ phòng ban', $managerHtml);
        $this->assertStringContainsString('Báo cáo nhiệm vụ', $managerHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $managerHtml);
        $this->assertStringNotContainsString('Nhật ký hoạt động', $managerHtml);
    }

    public function test_sidebar_marks_only_one_active_menu_between_department_tasks_and_reports(): void
    {
        Route::middleware('web')->group(function (): void {
            Route::get('/_test/department-tasks', fn () => view('layouts.app'))->name('department-tasks.index');
            Route::get('/_test/department-tasks/create', fn () => view('layouts.app'))->name('department-tasks.create');
            Route::get('/_test/department-tasks/reports', fn () => view('layouts.app'))->name('department-tasks.reports.index');
            Route::get('/_test/department-tasks/{id}', fn () => view('layouts.app'))->name('department-tasks.show');
        });
        app('router')->getRoutes()->refreshNameLookups();

        $director = User::factory()->director()->create(['username' => 'director_active_test']);

        $tasksIndexUrl = preg_quote(route('department-tasks.index'), '/');
        $reportsIndexUrl = preg_quote(route('department-tasks.reports.index'), '/');

        foreach (['/_test/department-tasks', '/_test/department-tasks/create', '/_test/department-tasks/42'] as $uri) {
            $response = $this->actingAs($director)->get($uri);
            $response->assertOk();
            $html = $response->getContent();

            $this->assertSame(1, substr_count($html, 'aria-current="page"'), "Expected exactly 1 active nav item on {$uri}");
            $this->assertMatchesRegularExpression(
                '/class="nav-link active"[^>]*href="'.$tasksIndexUrl.'"[^>]*aria-current="page"/s',
                $html,
                "Expected Nhiệm vụ phòng ban to be active on {$uri}"
            );
            $this->assertDoesNotMatchRegularExpression(
                '/class="nav-link active"[^>]*href="'.$reportsIndexUrl.'"[^>]*aria-current="page"/s',
                $html,
                "Expected Báo cáo nhiệm vụ NOT to be active on {$uri}"
            );
        }

        $reportResponse = $this->actingAs($director)->get('/_test/department-tasks/reports');
        $reportResponse->assertOk();
        $reportHtml = $reportResponse->getContent();

        $this->assertSame(1, substr_count($reportHtml, 'aria-current="page"'));
        $this->assertMatchesRegularExpression(
            '/class="nav-link active"[^>]*href="'.$reportsIndexUrl.'"[^>]*aria-current="page"/s',
            $reportHtml
        );
        $this->assertDoesNotMatchRegularExpression(
            '/class="nav-link active"[^>]*href="'.$tasksIndexUrl.'"[^>]*aria-current="page"/s',
            $reportHtml
        );
    }

    public function test_sidebar_handles_missing_routes_gracefully_without_dead_links(): void
    {
        $isolated = new RouteCollection;
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->getName() !== 'admin.accounts.index') {
                $isolated->add($route);
            }
        }
        $isolated->refreshNameLookups();
        $isolated->refreshActionLookups();
        app('router')->setRoutes($isolated);

        $admin = User::factory()->admin()->create(['username' => 'admin_missing_route']);
        $this->actingAs($admin);

        $html = view('layouts.app')->render();

        $this->assertStringContainsString('Quản lý tài khoản', $html);
        $this->assertStringContainsString('nav-link disabled', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
        $this->assertStringNotContainsString('href="#"', $html);
    }

    public function test_guest_layout_renders_without_sidebar_or_admin_header(): void
    {
        $html = view('layouts.guest')->render();

        $this->assertStringContainsString('lang="vi"', $html);
        $this->assertStringContainsString(config('app.name', 'Workvia'), $html);
        $this->assertStringContainsString('page-center', $html);
        $this->assertStringNotContainsString('id="sidebar-menu"', $html);
    }

    public function test_ui_components_render_expected_markup(): void
    {
        $button = (string) $this->blade('<x-ui.button variant="success" icon="ti-check">Lưu</x-ui.button>');
        $this->assertStringContainsString('type="button"', $button);
        $this->assertStringContainsString('btn-success', $button);
        $this->assertStringContainsString('ti-check', $button);

        $alert = (string) $this->blade('<x-ui.alert type="danger" title="Lỗi" :dismissible="true">Thất bại</x-ui.alert>');
        $this->assertStringContainsString('alert-danger', $alert);
        $this->assertStringContainsString('alert-dismissible', $alert);
        $this->assertStringContainsString('role="alert"', $alert);

        $badge = (string) $this->blade('<x-ui.badge variant="warning">Chờ duyệt</x-ui.badge>');
        $this->assertStringContainsString('bg-warning-lt', $badge);

        $card = (string) $this->blade('<x-ui.card title="Tiêu đề">Nội dung</x-ui.card>');
        $this->assertStringContainsString('card-title', $card);
        $this->assertStringContainsString('Nội dung', $card);

        $modal = (string) $this->blade('<x-ui.modal id="confirm-box" title="Xác nhận">Chi tiết</x-ui.modal>');
        $this->assertStringContainsString('id="confirm-box"', $modal);
        $this->assertStringContainsString('aria-labelledby="confirm-box-label"', $modal);

        $empty = (string) $this->blade('<x-ui.empty-state title="Trống" description="Chưa có mục nào" />');
        $this->assertStringContainsString('Trống', $empty);
        $this->assertStringContainsString('Chưa có mục nào', $empty);

        $header = (string) $this->blade('<x-ui.page-header title="Phòng ban" description="Danh sách" />');
        $this->assertStringContainsString('Phòng ban', $header);
        $this->assertStringContainsString('page-title', $header);
    }

    public function test_form_components_escape_output_show_errors_and_never_repopulate_passwords(): void
    {
        $errorBag = new ViewErrorBag;
        $errorBag->put('default', new MessageBag([
            'username' => ['Tên đăng nhập không hợp lệ.'],
        ]));
        View::share('errors', $errorBag);

        $session = $this->app['session.store'];
        $session->flashInput([
            'username' => '<script>alert(1)</script>',
            'password' => 'SuperSecret#123',
        ]);
        request()->setLaravelSession($session);

        $inputHtml = (string) $this->blade('<x-forms.input name="username" label="Tên đăng nhập" :required="true" />');
        $this->assertStringContainsString('is-invalid', $inputHtml);
        $this->assertStringContainsString('Tên đăng nhập không hợp lệ.', $inputHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $inputHtml);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $inputHtml);

        $passwordHtml = (string) $this->blade('<x-forms.input name="password" type="password" label="Mật khẩu" />');
        $this->assertStringNotContainsString('SuperSecret#123', $passwordHtml);

        $selectHtml = (string) $this->blade('<x-forms.select name="role" label="Vai trò" :options="$opts" selected="ADMIN" />', [
            'opts' => [RoleCode::ADMIN->value => RoleCode::ADMIN->label()],
        ]);
        $this->assertStringContainsString('Quản trị viên', $selectHtml);
        $this->assertStringContainsString('selected', $selectHtml);

        $textareaHtml = (string) $this->blade('<x-forms.textarea name="note" label="Ghi chú" value="Nội dung mẫu" />');
        $this->assertStringContainsString('Nội dung mẫu', $textareaHtml);

        $checkboxHtml = (string) $this->blade('<x-forms.checkbox name="is_active" label="Hoạt động" :checked="true" />');
        // Because _old_input exists without "is_active", an unchecked checkbox stays unchecked after validation failure.
        $this->assertStringNotContainsString('checked', $checkboxHtml);

        $checkedOldSession = $this->app['session.store'];
        $checkedOldSession->flashInput(['is_active' => '1']);
        request()->setLaravelSession($checkedOldSession);
        $checkboxCheckedHtml = (string) $this->blade('<x-forms.checkbox name="is_active" label="Hoạt động" :checked="false" />');
        $this->assertStringContainsString('checked', $checkboxCheckedHtml);
    }

    public function test_layout_preview_route_is_not_exposed_in_non_local_environment(): void
    {
        $this->assertSame('testing', app()->environment());
        $userCountBefore = User::query()->count();

        $this->get('/layout-preview?role=ADMIN')->assertNotFound();
        $this->get('/guest-layout-preview')->assertNotFound();

        $this->assertGuest();
        $this->assertSame($userCountBefore, User::query()->count());

        // Even if the sidebar partial receives a previewRole variable outside local env, guest must not get ADMIN menu.
        $sidebarHtml = view('partials.sidebar', ['previewRole' => RoleCode::ADMIN])->render();
        $this->assertStringNotContainsString('Quản lý tài khoản', $sidebarHtml);
        $this->assertStringContainsString('Vui lòng đăng nhập để hiển thị menu theo vai trò.', $sidebarHtml);
    }
}
