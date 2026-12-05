<?php

namespace App\Services;

use App\Exceptions\StaleRecordException;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Усі зміни рядка service_requests проходять тут: перевірка версії (оптимістичне блокування),
 * допустимість переходу й запис історії в одній транзакції (FR-15, FR-17).
 */
class RequestStateService
{
    public function __construct(
        private StatusTransitionGuard $guard,
        private StatusHistoryRecorder $history,
    ) {
    }

    /**
     * Перехід статусу з контролем версії та очікуваного старого статусу.
     *
     * @param array<string,mixed> $extra додаткові поля, що змінюються тим самим UPDATE (estimated_cost, final_cost…)
     */
    public function transition(
        ServiceRequest $request,
        string $to,
        int $expectedVersion,
        User $actor,
        ?string $comment = null,
        array $extra = [],
    ): void {
        $from = $request->status;
        $this->guard->assertAllowed($from, $to);

        DB::transaction(function () use ($request, $from, $to, $expectedVersion, $actor, $comment, $extra) {
            $this->versionedUpdate($request, $expectedVersion, ['status' => $to] + $extra, $from);
            $this->history->record($request->id, $from, $to, $actor->id, $comment);
        });

        $request->refresh();
    }

    /**
     * Зміна даних заявки без зміни статусу (редагування, діагностика, перепризначення…).
     * Версія збільшується на одиницю; історія — лише якщо передано коментар події.
     *
     * @param array<string,mixed> $fields
     */
    public function bump(
        ServiceRequest $request,
        int $expectedVersion,
        array $fields = [],
        ?User $actor = null,
        ?string $historyComment = null,
    ): void {
        DB::transaction(function () use ($request, $expectedVersion, $fields, $actor, $historyComment) {
            $this->versionedUpdate($request, $expectedVersion, $fields, $request->status);
            if ($historyComment !== null && $actor !== null) {
                $this->history->record($request->id, $request->status, $request->status, $actor->id, $historyComment);
            }
        });

        $request->refresh();
    }

    /** UPDATE ... WHERE id = ? AND version = ? [AND status = ?]; 0 рядків означає конфлікт. */
    private function versionedUpdate(ServiceRequest $request, int $expectedVersion, array $fields, ?string $expectedStatus): void
    {
        $query = ServiceRequest::query()
            ->whereKey($request->id)
            ->where('version', $expectedVersion);

        if ($expectedStatus !== null) {
            $query->where('status', $expectedStatus);
        }

        $affected = $query->update($fields + [
            'version' => DB::raw('version + 1'),
            'updated_at' => now(),
        ]);

        if ($affected === 0) {
            throw new StaleRecordException($request->id);
        }
    }
}
