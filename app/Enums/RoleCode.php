<?php

namespace App\Enums;

enum RoleCode: string
{
    case ADMIN = 'ADMIN';
    case DIRECTOR = 'DIRECTOR';
    case MANAGER = 'MANAGER';
    case EMPLOYEE = 'EMPLOYEE';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Quản trị viên',
            self::DIRECTOR => 'Giám đốc',
            self::MANAGER => 'Trưởng phòng',
            self::EMPLOYEE => 'Nhân viên',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
