<?php

namespace App\Http\Requests\Task;

use App\Models\DepartmentTask;
use Illuminate\Foundation\Http\FormRequest;

class AcceptDepartmentTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('departmentTask');

        if (! $task instanceof DepartmentTask) {
            return false;
        }

        return $this->user()?->can('accept', $task) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'acceptance_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'acceptance_note.string' => 'Ghi chú vướng mắc phải là chuỗi văn bản.',
            'acceptance_note.max' => 'Ghi chú vướng mắc không được vượt quá 2000 ký tự.',
        ];
    }
}
