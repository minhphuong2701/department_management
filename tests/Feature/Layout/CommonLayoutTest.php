<?php

namespace Tests\Feature\Layout;

use App\Enums\RoleCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $employee = User::factory()->employee()->create(['username' => 'emp_layout_test']);
        $this->actingAs($employee);

        $employeeHtml = view('layouts.app')->render();
        $this->assertStringContainsString('emp_layout_test', $employeeHtml);
        $this->assertStringContainsString('Nhân viên', $employeeHtml);
        $this->assertStringContainsString('Việc của tôi', $employeeHtml);
        $this->assertStringNotContainsString('Quản lý tài khoản', $employeeHtml);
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

        $this->get('/layout-preview')->assertNotFound();
        $this->get('/guest-layout-preview')->assertNotFound();
    }
}
