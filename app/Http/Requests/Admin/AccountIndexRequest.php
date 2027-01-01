<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;

#[RedirectToRoute('admin.accounts.index')]
class AccountIndexRequest extends FormRequest
{
    /**
     * Quyền truy cập đã được kiểm tra bởi middleware role:ADMIN.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Quy tắc kiểm tra dữ liệu tìm kiếm và lọc tài khoản.
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Thông báo lỗi kiểm tra dữ liệu đầu vào.
     */
    public function messages(): array
    {
        return [
            'keyword.string' => 'Từ khóa tìm kiếm không hợp lệ.',
            'keyword.max' => 'Từ khóa tìm kiếm không được vượt quá :max ký tự.',

            'role_id.integer' => 'Mã vai trò không hợp lệ.',
            'role_id.exists' => 'Vai trò được chọn không tồn tại.',

            'department_id.integer' => 'Mã phòng ban không hợp lệ.',
            'department_id.exists' => 'Phòng ban được chọn không tồn tại.',

            'status.boolean' => 'Trạng thái tài khoản không hợp lệ.',
        ];
    }
}
