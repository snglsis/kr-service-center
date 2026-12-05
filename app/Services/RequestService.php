<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Status;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RequestService
{
    public function __construct(
        private StatusHistoryRecorder $history,
        private RequestStateService $state,
    ) {
    }

    /**
     * FR-04: створення заявки. Клієнт створює для себе; приймальник — від імені клієнта.
     *
     * @param array{equipment_id?:?int,type?:?string,brand?:?string,model?:?string,serial_number?:?string,
     *              fault_description:string,priority?:?string,client_id?:?int} $data
     */
    public function create(User $actor, array $data): ServiceRequest
    {
        if ($actor->isClient()) {
            $clientId = $actor->id;
        } elseif ($actor->isReceptionist()) {
            $clientId = (int) ($data['client_id'] ?? 0);
            if (! User::where('id', $clientId)->where('role', User::CLIENT)->exists()) {
                throw new BusinessRuleException('Оберіть клієнта, від імені якого створюється заявка.');
            }
        } else {
            throw new BusinessRuleException('Виконавець не може створювати заявки.');
        }

        return DB::transaction(function () use ($actor, $clientId, $data) {
            $equipment = $this->resolveEquipment($clientId, $data);

            $request = new ServiceRequest([
                'fault_description' => $data['fault_description'],
                'priority' => $data['priority'] ?? 'normal',
            ]);
            $request->client_id = $clientId;
            $request->equipment_id = $equipment->id;
            $request->status = Status::NEW;
            $request->version = 1;
            $request->request_number = 'TMP-'.Str::uuid();
            $request->save();

            $request->request_number = sprintf('RQ-%s-%06d', now()->format('Y'), $request->id);
            $request->save();

            $this->history->record($request->id, null, Status::NEW, $actor->id, 'Заявку створено');

            return $request;
        });
    }

    private function resolveEquipment(int $clientId, array $data): Equipment
    {
        if (! empty($data['equipment_id'])) {
            $equipment = Equipment::find($data['equipment_id']);
            if (! $equipment || $equipment->client_id !== $clientId) {
                throw new BusinessRuleException('Обладнання не належить клієнту.');
            }

            return $equipment;
        }

        return Equipment::create([
            'client_id' => $clientId,
            'type' => $data['type'],
            'brand' => $data['brand'],
            'model' => $data['model'],
            'serial_number' => $data['serial_number'] ?? null,
        ]);
    }

    /** FR-06: редагування початкових даних (до початку діагностики) із контролем версії. */
    public function updateInitialData(ServiceRequest $request, User $actor, array $data, int $version): void
    {
        if (! in_array($request->status, [Status::NEW, Status::ASSIGNED], true)) {
            throw new BusinessRuleException('Початкові дані можна змінювати лише до початку діагностики.');
        }

        $this->state->bump($request, $version, [
            'fault_description' => $data['fault_description'],
            'priority' => $data['priority'] ?? $request->priority,
        ], $actor, 'Змінено початкові дані заявки');
    }

    /** FR-05, FR-16: список за роллю з пошуком, фільтрами й пагінацією. */
    public function search(User $user, array $filters): LengthAwarePaginator
    {
        $query = ServiceRequest::query()->with(['client', 'equipment', 'activeAssignment.executor']);
        $this->scopeForUser($query, $user);

        if (! empty($filters['status']) && isset(Status::LABELS[$filters['status']])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }
        if (! empty($filters['executor_id']) && ! $user->isClient()) {
            $query->whereHas('activeAssignment', fn (Builder $q) => $q->where('executor_id', (int) $filters['executor_id']));
        }
        if (! empty($filters['q'])) {
            $term = '%'.addcslashes(trim($filters['q']), '%_\\').'%';
            $query->where(function (Builder $q) use ($term, $user) {
                $q->where('request_number', 'like', $term)
                    ->orWhereHas('equipment', fn (Builder $e) => $e->where('brand', 'like', $term)
                        ->orWhere('model', 'like', $term)->orWhere('type', 'like', $term));
                if (! $user->isClient()) {
                    $q->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', $term));
                }
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    /** Область видимості записів за роллю (FR-03, NFR-SEC-01). */
    public function scopeForUser(Builder $query, User $user): void
    {
        if ($user->isClient()) {
            $query->where('client_id', $user->id);
        } elseif ($user->isExecutor()) {
            $query->whereHas('activeAssignment', fn (Builder $q) => $q->where('executor_id', $user->id));
        } elseif (! $user->isReceptionist()) {
            $query->whereRaw('1 = 0');
        }
    }
}
