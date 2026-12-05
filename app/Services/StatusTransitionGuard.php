<?php

namespace App\Services;

use App\Exceptions\InvalidTransitionException;
use App\Support\Status;

/** Єдине джерело допустимих переходів статусів (таблиця 2.2). */
final class StatusTransitionGuard
{
    private const ALLOWED = [
        Status::NEW => [Status::ASSIGNED],                                   // T2
        Status::ASSIGNED => [Status::DIAGNOSTICS],                           // T3
        Status::DIAGNOSTICS => [Status::AWAITING],                           // T4
        Status::AWAITING => [Status::APPROVED, Status::REJECTED],            // T5, T6
        Status::APPROVED => [Status::IN_PROGRESS],                           // T7
        Status::IN_PROGRESS => [Status::AWAITING, Status::COMPLETED],        // T8, T9
        // Status::COMPLETED та Status::REJECTED — кінцеві, вихідних переходів немає
    ];

    public function isAllowed(?string $from, string $to): bool
    {
        if ($from === null) {
            return $to === Status::NEW; // T1
        }

        return in_array($to, self::ALLOWED[$from] ?? [], true);
    }

    public function assertAllowed(?string $from, string $to): void
    {
        if (! $this->isAllowed($from, $to)) {
            throw new InvalidTransitionException(
                'Перехід «'.Status::label($from).'» → «'.Status::label($to).'» не дозволено.'
            );
        }
    }
}
