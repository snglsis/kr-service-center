<?php

namespace App\Support;

/** Коди статусів заявки та їхні українські назви (таблиця 2.1). */
final class Status
{
    public const NEW = 'new';
    public const ASSIGNED = 'assigned';
    public const DIAGNOSTICS = 'diagnostics';
    public const AWAITING = 'awaiting_approval';
    public const APPROVED = 'approved';
    public const IN_PROGRESS = 'in_progress';
    public const COMPLETED = 'completed';
    public const REJECTED = 'rejected';

    public const LABELS = [
        self::NEW => 'Нова',
        self::ASSIGNED => 'Призначена',
        self::DIAGNOSTICS => 'Діагностика',
        self::AWAITING => 'Очікує погодження',
        self::APPROVED => 'Погоджена',
        self::IN_PROGRESS => 'У роботі',
        self::COMPLETED => 'Завершена',
        self::REJECTED => 'Відхилена',
    ];

    public const BADGES = [
        self::NEW => 'secondary',
        self::ASSIGNED => 'info',
        self::DIAGNOSTICS => 'primary',
        self::AWAITING => 'warning',
        self::APPROVED => 'success',
        self::IN_PROGRESS => 'primary',
        self::COMPLETED => 'success',
        self::REJECTED => 'danger',
    ];

    public static function label(?string $code): string
    {
        return self::LABELS[$code] ?? (string) $code;
    }
}
