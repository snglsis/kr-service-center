<?php

namespace App\Policies;

use App\Models\ServiceRequest;
use App\Models\User;

/** Перевірка ролі та належності конкретного об’єкта (NFR-SEC-01, FR-03). */
class ServiceRequestPolicy
{
    public function create(User $user): bool
    {
        return $user->isClient() || $user->isReceptionist();
    }

    public function view(User $user, ServiceRequest $request): bool
    {
        return match ($user->role) {
            User::CLIENT => (int) $request->client_id === (int) $user->id,
            User::RECEPTIONIST => true,
            User::EXECUTOR => $this->isAssignedExecutor($user, $request),
            default => false,
        };
    }

    /** Редагування початкових даних і розподіл — повноваження приймальника. */
    public function update(User $user, ServiceRequest $request): bool
    {
        return $user->isReceptionist();
    }

    public function assign(User $user, ServiceRequest $request): bool
    {
        return $user->isReceptionist();
    }

    /** Діагностика, роботи, результат, завершення — лише призначений виконавець. */
    public function work(User $user, ServiceRequest $request): bool
    {
        return $user->isExecutor() && $this->isAssignedExecutor($user, $request);
    }

    public function complete(User $user, ServiceRequest $request): bool
    {
        return $this->work($user, $request);
    }

    /** Погоджує лише клієнт — власник заявки (приймальник не може). */
    public function approve(User $user, ServiceRequest $request): bool
    {
        return $user->isClient() && (int) $request->client_id === (int) $user->id;
    }

    private function isAssignedExecutor(User $user, ServiceRequest $request): bool
    {
        return (int) optional($request->activeAssignment)->executor_id === (int) $user->id;
    }
}
