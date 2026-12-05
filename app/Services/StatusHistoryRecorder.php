<?php

namespace App\Services;

use App\Models\StatusHistory;

class StatusHistoryRecorder
{
    /** Запис історії; викликається всередині тієї самої транзакції, що й зміна статусу (FR-15). */
    public function record(int $requestId, ?string $old, string $new, int $authorId, ?string $comment = null): void
    {
        StatusHistory::create([
            'request_id' => $requestId,
            'old_status' => $old,
            'new_status' => $new,
            'changed_by' => $authorId,
            'changed_at' => now(),
            'comment' => $comment,
        ]);
    }
}
