<?php

namespace App\Exceptions;

use RuntimeException;

/** Запис змінено іншим користувачем (застаріла версія або статус), FR-17. */
class StaleRecordException extends RuntimeException
{
    public function __construct(public readonly int $requestId)
    {
        parent::__construct('Запис було змінено іншим працівником. Завантажте актуальні дані та повторіть редагування.');
    }
}
