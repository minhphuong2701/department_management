<?php

namespace App\Http\Requests\Task;

use App\Models\Department;
use App\Models\DepartmentTask;
use App\Services\Task\DepartmentTaskService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        return [
            'department_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'expected_result' => ['required', 'string'],
            'priority' => ['required', 'string', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'URGENT'])],
            'start_at' => ['nullable', 'date'],
            'deadline_at' => ['required', 'date'],
        ];
    }

    /**
     * Perform timezone-aware deadline checks (display_timezone -> UTC) and
     * department assignment eligibility validation using shared service/model rules.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->has('department_id')) {
                    $departmentId = (int) $this->input('department_id');
                    $isEligible = Department::query()
                        ->eligibleForTaskAssignment()
                        ->whereKey($departmentId)
                        ->exists();

                    if (! $isEligible) {
                        $validator->errors()->add(
                            'department_id',
                            'Phòng ban được chọn không tồn tại, đã ngừng hoạt động hoặc chưa có Trưởng phòng đủ điều kiện tiếp nhận.'
                        );
                    }
                }

                if ($validator->errors()->has('deadline_at')) {
                    return;
                }

                $deadlineUtc = DepartmentTaskService::parseDisplayDateTimeToUtc($this->input('deadline_at'));
                if (! ($deadlineUtc instanceof CarbonImmutable)) {
                    $validator->errors()->add('deadline_at', 'Thời hạn hoàn thành không hợp lệ.');

                    return;
                }

                $nowUtc = CarbonImmutable::now('UTC');
                if ($deadlineUtc->lessThanOrEqualTo($nowUtc)) {
                    $validator->errors()->add(
                        'deadline_at',
                        'Thời hạn hoàn thành phải lớn hơn thời điểm hiện tại.'
                    );

                    return;
                }

                if ($this->filled('start_at') && ! $validator->errors()->has('start_at')) {
                    $startUtc = DepartmentTaskService::parseDisplayDateTimeToUtc($this->input('start_at'));
                    if ($startUtc instanceof CarbonImmutable && $deadlineUtc->lessThanOrEqualTo($startUtc)) {
                        $validator->errors()->add(
                            'deadline_at',
                            'Thời hạn hoàn thành phải sau thời điểm bắt đầu.'
                        );
                    }
                }
            },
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
            'title.required' => 'Vui lòng nhập tiêu đề nhiệm vụ.',
            'title.max' => 'Tiêu đề nhiệm vụ không được vượt quá 255 ký tự.',
            'description.required' => 'Vui lòng nhập mô tả nhiệm vụ.',
            'expected_result.required' => 'Vui lòng nhập kết quả mong muốn.',
            'priority.required' => 'Vui lòng chọn độ ưu tiên.',
            'priority.in' => 'Độ ưu tiên không hợp lệ.',
            'start_at.date' => 'Thời điểm bắt đầu không hợp lệ.',
            'deadline_at.required' => 'Vui lòng chọn thời hạn hoàn thành.',
            'deadline_at.date' => 'Thời hạn hoàn thành không hợp lệ.',
        ];
    }
}
