<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Status;
use Illuminate\Support\Facades\DB;

class ApprovalService
{
    public function __construct(private RequestStateService $state)
    {
    }

    /** FR-12, T5: клієнт погоджує перелік робіт у цілому. */
    public function approve(ServiceRequest $request, int $version, User $actor): void
    {
        $this->decide($request, $version, $actor, 'APPROVED', Status::APPROVED, 'Клієнт погодив перелік робіт');
    }

    /** FR-12, T6: клієнт відхиляє перелік; заявка переходить у кінцевий статус. */
    public function decline(ServiceRequest $request, int $version, User $actor): void
    {
        $this->decide($request, $version, $actor, 'REJECTED', Status::REJECTED, 'Клієнт відхилив перелік робіт');
    }

    private function decide(ServiceRequest $request, int $version, User $actor, string $itemStatus, string $to, string $comment): void
    {
        if ($request->status !== Status::AWAITING) {
            throw new BusinessRuleException('Заявка не очікує рішення клієнта.');
        }

        DB::transaction(function () use ($request, $version, $actor, $itemStatus, $to, $comment) {
            // Спершу перехід із перевіркою версії: за конфлікту зміни позицій відкотяться разом із ним.
            $this->state->transition($request, $to, $version, $actor, $comment);

            $request->works()->where('approval_status', 'PENDING')->update([
                'approval_status' => $itemStatus,
                'approved_at' => now(),
            ]);
        });
    }
}
