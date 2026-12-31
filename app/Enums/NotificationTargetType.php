<?php

namespace App\Enums;

use Illuminate\Support\Facades\Route;

enum NotificationTargetType: string
{
    case DEPARTMENT_TASK = 'DEPARTMENT_TASK';
    case TASK = 'TASK';
    case MEETING = 'MEETING';
    case ANNOUNCEMENT = 'ANNOUNCEMENT';

    public function label(): string
    {
        return match ($this) {
            self::DEPARTMENT_TASK => 'Nhiệm vụ phòng ban',
            self::TASK => 'Công việc',
            self::MEETING => 'Lịch họp',
            self::ANNOUNCEMENT => 'Bảng tin chung',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DEPARTMENT_TASK => 'ti ti-clipboard-list',
            self::TASK => 'ti ti-checkbox',
            self::MEETING => 'ti ti-calendar-event',
            self::ANNOUNCEMENT => 'ti ti-speakerphone',
        };
    }

    /**
     * Resolve internal route URL if the target module route has been registered.
     * Links never grant additional authorization; target routes enforce their own Policy.
     */
    public function routeUrl(int $targetId): ?string
    {
        $routeName = match ($this) {
            self::DEPARTMENT_TASK => 'department-tasks.show',
            self::TASK => 'tasks.show',
            self::MEETING => 'meetings.show',
            self::ANNOUNCEMENT => 'announcements.show',
        };

        if (! Route::has($routeName)) {
            return null;
        }

        return route($routeName, $targetId);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
