<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Assignment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Status;
use Illuminate\Support\Facades\DB;

class AssignmentService
{
    public function __construct(private RequestStateService $state)
    {
    }

    /** FR-07 (T2) та FR-08: призначення й перепризначення виконавця. */
    public function assign(ServiceRequest $request, User $executor, int $version, User $actor): void
    {
        if (! $executor->isExecutor() || ! $executor->is_active) {
            throw new BusinessRuleException('Обраний користувач не є активним виконавцем.');
        }
        if (! in_array($request->status, [Status::NEW, Status::ASSIGNED, Status::DIAGNOSTICS], true)) {
            throw new BusinessRuleException('Для поточного статусу призначення виконавця недоступне.');
        }

        DB::transaction(function () use ($request, $executor, $version, $actor) {
            $isReassign = $request->status !== Status::NEW;

            // Попереднє активне призначення зберігається як історичне.
            Assignment::where('request_id', $request->id)->whereNotNull('active_request_id')->update([
                'status' => 'replaced',
                'completed_at' => now(),
                'active_request_id' => null,
            ]);

            Assignment::create([
                'request_id' => $request->id,
                'executor_id' => $executor->id,
                'assigned_by' => $actor->id,
                'assigned_at' => now(),
                'status' => 'active',
                'active_request_id' => $request->id,
            ]);

            if ($isReassign) {
                $this->state->bump($request, $version, [], $actor, "Перепризначено виконавця: {$executor->name}");
            } else {
                $this->state->transition($request, Status::ASSIGNED, $version, $actor, "Призначено виконавця: {$executor->name}");
            }
        });
    }
}
