<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\ExecutionResult;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Money;
use App\Support\Status;

class CompletionService
{
    public function __construct(private RequestStateService $state)
    {
    }

    /** FR-13: збереження результату виконання (один запис на заявку). */
    public function saveResult(ServiceRequest $request, array $data, int $version, User $actor): void
    {
        if ($request->status !== Status::IN_PROGRESS) {
            throw new BusinessRuleException('Результат можна вносити лише у статусі «У роботі».');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $data, $version, $actor) {
            ExecutionResult::updateOrCreate(
                ['request_id' => $request->id],
                [
                    'executor_id' => $actor->id,
                    'result_description' => $data['result_description'],
                    'notes' => $data['notes'] ?? null,
                    'performed_at' => now(),
                ],
            );
            $this->state->bump($request, $version);
        });
    }

    /** FR-14: умови завершення перевіряються на сервері незалежно від інтерфейсу. */
    public function assertCanComplete(ServiceRequest $request): void
    {
        if ($request->status !== Status::IN_PROGRESS) {
            throw new BusinessRuleException('Завершити можна лише заявку у статусі «У роботі».');
        }
        $result = $request->executionResult()->first();
        if (! $result || trim((string) $result->result_description) === '') {
            throw new BusinessRuleException('Спочатку внесіть результат ремонту.');
        }
        if ($request->works()->where('approval_status', '!=', 'APPROVED')->exists()) {
            throw new BusinessRuleException('Є роботи, які клієнт ще не погодив.');
        }
    }

    /** T9: завершення; остаточна вартість = сума погоджених позицій. */
    public function complete(ServiceRequest $request, int $version, User $actor): void
    {
        $this->assertCanComplete($request);

        $final = Money::sum($request->works()->where('approval_status', 'APPROVED')->pluck('total_price'));

        $this->state->transition($request, Status::COMPLETED, $version, $actor, 'Заявку завершено', ['final_cost' => $final]);
    }
}
