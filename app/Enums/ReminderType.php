<?php

namespace App\Enums;

enum ReminderType: string
{
    case DUE_SOON = 'DUE_SOON';
    case OVERDUE = 'OVERDUE';

    public function label(): string
    {
        return match ($this) {
            self::DUE_SOON => 'Sắp đến hạn',
            self::OVERDUE => 'Quá hạn',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
