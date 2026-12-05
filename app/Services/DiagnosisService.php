<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Diagnosis;
use App\Models\RequestWork;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkType;
use App\Support\Money;
use App\Support\Status;
use Illuminate\Support\Facades\DB;

class DiagnosisService
{
    public function __construct(private RequestStateService $state)
    {
    }

    /** T3: виконавець розпочинає діагностику. */
    public function start(ServiceRequest $request, int $version, User $actor): void
    {
        $this->state->transition($request, Status::DIAGNOSTICS, $version, $actor, 'Розпочато діагностику');
    }

    /** FR-09: збереження результату діагностики. */
    public function saveDiagnosis(ServiceRequest $request, array $data, int $version, User $actor): void
    {
        if ($request->status !== Status::DIAGNOSTICS) {
            throw new BusinessRuleException('Діагностику можна вносити лише у статусі «Діагностика».');
        }

        DB::transaction(function () use ($request, $data, $version, $actor) {
            Diagnosis::create([
                'request_id' => $request->id,
                'executor_id' => $actor->id,
                'description' => $data['description'],
                'recommendation' => $data['recommendation'] ?? null,
                'diagnosed_at' => now(),
            ]);
            $this->state->bump($request, $version);
        });
    }

    /** FR-10, FR-11: додавання позиції переліку робіт із розрахунком вартості. */
    public function addWork(ServiceRequest $request, array $data, int $version, User $actor): void
    {
        if (! in_array($request->status, [Status::DIAGNOSTICS, Status::IN_PROGRESS], true)) {
            throw new BusinessRuleException('Додавати роботи можна у статусах «Діагностика» та «У роботі».');
        }

        $type = WorkType::where('id', $data['work_type_id'])->where('is_active', true)->first();
        if (! $type) {
            throw new BusinessRuleException('Обраний вид робіт недоступний.');
        }

        $quantity = (string) $data['quantity'];
        $unitPrice = (string) ($data['unit_price'] ?? $type->base_price);

        if (Money::toCents($quantity) <= 0) {
            throw new BusinessRuleException('Кількість має бути додатною.');
        }

        DB::transaction(function () use ($request, $data, $type, $quantity, $unitPrice, $version) {
            RequestWork::create([
                'request_id' => $request->id,
                'work_type_id' => $type->id,
                'description' => $data['description'] ?? null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => Money::itemTotal($quantity, $unitPrice),
                'approval_status' => 'PENDING',
            ]);
            $this->state->bump($request, $version);
        });
    }

    /** T4 (з діагностики) та T8 (зі стану «У роботі», нова робота): передання на погодження. */
    public function submitForApproval(ServiceRequest $request, int $version, User $actor): void
    {
        if ($request->status === Status::DIAGNOSTICS) {
            if (! $request->diagnoses()->exists()) {
                throw new BusinessRuleException('Спочатку збережіть результат діагностики.');
            }
            if (! $request->works()->exists()) {
                throw new BusinessRuleException('Додайте щонайменше одну роботу.');
            }
            $comment = 'Перелік робіт передано на погодження';
        } elseif ($request->status === Status::IN_PROGRESS) {
            if (! $request->works()->where('approval_status', 'PENDING')->exists()) {
                throw new BusinessRuleException('Немає нових робіт, що потребують погодження.');
            }
            $comment = 'Додано нові роботи, потрібне повторне погодження';
        } else {
            throw new BusinessRuleException('Для поточного статусу передання на погодження недоступне.');
        }

        $estimated = Money::sum(
            $request->works()->where('approval_status', '!=', 'REJECTED')->pluck('total_price')
        );

        $this->state->transition($request, Status::AWAITING, $version, $actor, $comment, ['estimated_cost' => $estimated]);
    }

    /** T7: початок ремонту — лише коли всі роботи погоджені. */
    public function startWork(ServiceRequest $request, int $version, User $actor): void
    {
        if ($request->works()->where('approval_status', '!=', 'APPROVED')->exists()) {
            throw new BusinessRuleException('Є роботи, які клієнт ще не погодив.');
        }

        $this->state->transition($request, Status::IN_PROGRESS, $version, $actor, 'Розпочато ремонт');
    }
}
