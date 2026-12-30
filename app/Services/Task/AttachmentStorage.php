<?php

namespace App\Services\Task;

use App\Models\TaskAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AttachmentStorage
{
    /**
     * Kiểm tra định dạng/dung lượng tệp (tối đa 10 MB), lưu vào private disk 'local'
     * và tạo bản ghi TaskAttachment; tự động xóa tệp nếu ghi cơ sở dữ liệu thất bại (NFR-10).
     *
     * @param  array{submission_id?: int, report_id?: int}  $owner
     */
    public function store(UploadedFile $file, array $owner, int $userId): TaskAttachment
    {
        Validator::make(
            ['file' => $file],
            ['file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip']],
            [
                'file.max' => 'Tệp không được vượt quá 10 MB.',
                'file.mimes' => 'Loại tệp không được hỗ trợ.',
            ],
        )->validate();

        $path = $file->store('attachments', 'local');

        if ($path === false) {
            throw new \RuntimeException('Không lưu được tệp.');
        }

        try {
            return TaskAttachment::create([
                'submission_id' => $owner['submission_id'] ?? null,
                'report_id' => $owner['report_id'] ?? null,
                'original_name' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'uploaded_by' => $userId,
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }
    }
}
