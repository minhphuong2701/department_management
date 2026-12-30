<?php

namespace App\Enums;

enum TaskStatus: string
{
    case PENDING = 'PENDING';
    case IN_PROGRESS = 'IN_PROGRESS';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case REVISION_REQUIRED = 'REVISION_REQUIRED';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Chờ thực hiện',
            self::IN_PROGRESS => 'Đang thực hiện',
            self::PENDING_REVIEW => 'Chờ nghiệm thu',
            self::REVISION_REQUIRED => 'Yêu cầu sửa',
            self::COMPLETED => 'Hoàn thành',
            self::CANCELLED => 'Đã hủy',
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
