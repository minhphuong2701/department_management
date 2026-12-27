<?php

namespace App\Enums;

enum DepartmentTaskStatus: string
{
    case PENDING_ACCEPTANCE = 'PENDING_ACCEPTANCE';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case REVISION_REQUESTED = 'REVISION_REQUESTED';
    case COMPLETED = 'COMPLETED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_ACCEPTANCE => 'Chờ tiếp nhận',
            self::IN_PROGRESS => 'Đang triển khai',
            self::PENDING_REVIEW => 'Chờ Giám đốc xác nhận',
            self::REVISION_REQUESTED => 'Yêu cầu bổ sung',
            self::COMPLETED => 'Hoàn thành',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
