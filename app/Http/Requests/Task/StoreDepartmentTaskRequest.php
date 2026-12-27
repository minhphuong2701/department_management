<?php

namespace App\Http\Requests\Task;

use App\Models\DepartmentTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class StoreDepartmentTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DepartmentTask::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $departmentRules = ['required', 'integer', 'min:1'];

        if (Schema::hasTable('departments')) {
            $existsRule = Rule::exists('departments', 'id');

            if (Schema::hasColumn('departments', 'is_active')) {
                $existsRule->where('is_active', true);
            }

            $departmentRules[] = $existsRule;
        }

        return [
            'department_id' => $departmentRules,
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'expected_result' => ['required', 'string'],
            'priority' => ['required', 'string', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'URGENT'])],
            'start_at' => ['nullable', 'date'],
            'deadline_at' => ['required', 'date', 'after:start_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'department_id.required' => 'Vui lòng chọn phòng ban phụ trách.',
            'department_id.integer' => 'Phòng ban không hợp lệ.',
            'department_id.exists' => 'Phòng ban được chọn không tồn tại hoặc đã ngừng hoạt động.',
            'title.required' => 'Vui lòng nhập tiêu đề nhiệm vụ.',
            'title.max' => 'Tiêu đề nhiệm vụ không được vượt quá 255 ký tự.',
            'description.required' => 'Vui lòng nhập mô tả nhiệm vụ.',
            'expected_result.required' => 'Vui lòng nhập kết quả mong muốn.',
            'priority.required' => 'Vui lòng chọn độ ưu tiên.',
            'priority.in' => 'Độ ưu tiên không hợp lệ.',
            'start_at.date' => 'Thời điểm bắt đầu không hợp lệ.',
            'deadline_at.required' => 'Vui lòng chọn thời hạn hoàn thành.',
            'deadline_at.date' => 'Thời hạn hoàn thành không hợp lệ.',
            'deadline_at.after' => 'Thời hạn hoàn thành phải sau thời điểm bắt đầu.',
        ];
    }
}
