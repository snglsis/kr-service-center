<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkType;
use App\Services\AssignmentService;
use App\Support\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ключові перевірки з таблиці 5.3: TC-ACC, TC-BIZ, TC-CONC, TC-HIST, TC-DATA, TC-VAL. */
class ServiceCenterTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** Заявка у заданому статусі з призначеним виконавцем. */
    private function request(string $status, ?User $executor = null, ?User $client = null): ServiceRequest
    {
        $client ??= $this->user(User::CLIENT);
        $sr = ServiceRequest::factory()->create(['client_id' => $client->id, 'status' => $status]);
        if ($executor) {
            $reception = $this->user(User::RECEPTIONIST);
            \App\Models\Assignment::create([
                'request_id' => $sr->id, 'executor_id' => $executor->id, 'assigned_by' => $reception->id,
                'assigned_at' => now(), 'status' => 'active', 'active_request_id' => $sr->id,
            ]);
        }

        return $sr->refresh();
    }

    public function test_client_cannot_see_foreign_request(): void   // TC-ACC-01
    {
        $other = $this->request(Status::NEW);
        $client = $this->user(User::CLIENT);

        $this->actingAs($client)->get(route('requests.show', $other->id))->assertNotFound();
    }

    public function test_executor_cannot_change_unassigned_request(): void   // TC-ACC-02
    {
        $sr = $this->request(Status::IN_PROGRESS, $this->user(User::EXECUTOR));
        $stranger = $this->user(User::EXECUTOR);

        $this->actingAs($stranger)->post(route('requests.complete', $sr->id), ['version' => $sr->version])->assertNotFound();
        $this->assertSame(Status::IN_PROGRESS, $sr->fresh()->status);
    }

    public function test_receptionist_cannot_approve_for_client(): void   // TC-ACC-03
    {
        $sr = $this->request(Status::AWAITING);
        $this->actingAs($this->user(User::RECEPTIONIST))
            ->post(route('requests.works.approve', $sr->id), ['version' => $sr->version])->assertForbidden();
    }

    public function test_cannot_complete_without_result(): void   // TC-BIZ-01
    {
        $ex = $this->user(User::EXECUTOR);
        $sr = $this->request(Status::IN_PROGRESS, $ex);

        $this->actingAs($ex)->post(route('requests.complete', $sr->id), ['version' => $sr->version])
            ->assertRedirect()->assertSessionHas('error', 'Спочатку внесіть результат ремонту.');
        $this->assertSame(Status::IN_PROGRESS, $sr->fresh()->status);
        $this->assertSame(1, $sr->fresh()->version);
    }

    public function test_cannot_complete_with_unapproved_work(): void   // TC-BIZ-02
    {
        $ex = $this->user(User::EXECUTOR);
        $sr = $this->request(Status::IN_PROGRESS, $ex);
        $type = WorkType::create(['name' => 'Тест', 'base_price' => '100.00', 'is_active' => true]);
        $sr->works()->create(['work_type_id' => $type->id, 'quantity' => '1.00', 'unit_price' => '100.00', 'total_price' => '100.00', 'approval_status' => 'PENDING']);
        $sr->executionResult()->create(['executor_id' => $ex->id, 'result_description' => 'Готово', 'performed_at' => now()]);

        $this->actingAs($ex)->post(route('requests.complete', $sr->id), ['version' => $sr->version])
            ->assertSessionHas('error');
        $this->assertSame(Status::IN_PROGRESS, $sr->fresh()->status);
    }

    public function test_successful_completion_writes_history_and_final_cost(): void   // TC-HIST-01
    {
        $ex = $this->user(User::EXECUTOR);
        $sr = $this->request(Status::IN_PROGRESS, $ex);
        $type = WorkType::create(['name' => 'Тест', 'base_price' => '100.00', 'is_active' => true]);
        $sr->works()->create(['work_type_id' => $type->id, 'quantity' => '1.50', 'unit_price' => '100.00', 'total_price' => '150.00', 'approval_status' => 'APPROVED']);
        $sr->executionResult()->create(['executor_id' => $ex->id, 'result_description' => 'Готово', 'performed_at' => now()]);

        $this->actingAs($ex)->post(route('requests.complete', $sr->id), ['version' => $sr->version])->assertRedirect();

        $fresh = $sr->fresh();
        $this->assertSame(Status::COMPLETED, $fresh->status);
        $this->assertSame('150.00', $fresh->final_cost);
        $this->assertSame(2, $fresh->version);
        $h = $fresh->history()->latest('id')->first();
        $this->assertSame([Status::IN_PROGRESS, Status::COMPLETED, $ex->id], [$h->old_status, $h->new_status, $h->changed_by]);
    }

    public function test_second_save_with_stale_version_is_rejected(): void   // TC-CONC-01
    {
        $sr = ServiceRequest::factory()->create(['version' => 3]);
        $user = $this->user(User::RECEPTIONIST);

        $this->actingAs($user)->patch(route('requests.update', $sr->id), ['fault_description' => 'Зміна А', 'version' => 3])->assertRedirect();
        $this->actingAs($user)->patch(route('requests.update', $sr->id), ['fault_description' => 'Зміна Б', 'version' => 3])->assertStatus(409);

        $this->assertSame('Зміна А', $sr->fresh()->fault_description);
        $this->assertSame(4, $sr->fresh()->version);
    }

    public function test_history_is_rolled_back_with_failed_transition(): void   // TC-DATA-01
    {
        $ex = $this->user(User::EXECUTOR);
        $sr = $this->request(Status::ASSIGNED, $ex);
        $before = $sr->history()->count();

        $this->actingAs($ex)->post(route('requests.diagnosis.start', $sr->id), ['version' => 99])->assertStatus(409);

        $this->assertSame(Status::ASSIGNED, $sr->fresh()->status);
        $this->assertSame($before, $sr->history()->count());
    }

    public function test_invalid_work_values_are_rejected(): void   // TC-VAL-02
    {
        $ex = $this->user(User::EXECUTOR);
        $sr = $this->request(Status::DIAGNOSTICS, $ex);
        $type = WorkType::create(['name' => 'Тест', 'base_price' => '100.00', 'is_active' => true]);

        $this->actingAs($ex)->post(route('requests.works.add', $sr->id), ['version' => $sr->version, 'work_type_id' => $type->id, 'quantity' => '0'])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($ex)->post(route('requests.works.add', $sr->id), ['version' => $sr->version, 'work_type_id' => $type->id, 'quantity' => '1', 'unit_price' => '-5'])
            ->assertSessionHasErrors('unit_price');
        $this->assertSame(0, $sr->works()->count());
    }

    public function test_only_one_active_assignment_per_request(): void   // FR-08
    {
        $reception = $this->user(User::RECEPTIONIST);
        $a = $this->user(User::EXECUTOR);
        $b = $this->user(User::EXECUTOR);
        $sr = ServiceRequest::factory()->create();
        $svc = app(AssignmentService::class);

        $svc->assign($sr, $a, $sr->version, $reception);
        $svc->assign($sr->refresh(), $b, $sr->version, $reception);

        $this->assertSame(1, $sr->assignments()->whereNotNull('active_request_id')->count());
        $this->assertSame(2, $sr->assignments()->count());
        $this->assertSame($b->id, $sr->fresh()->activeAssignment->executor_id);
    }

    public function test_registration_forces_client_role_and_long_password(): void   // FR-01, NFR-SEC-02
    {
        $this->post('/register', ['name' => 'Т', 'email' => 't@example.test', 'password' => 'short', 'password_confirmation' => 'short', 'role' => 'executor'])
            ->assertSessionHasErrors('password');

        $this->post('/register', ['name' => 'Т', 'email' => 't@example.test', 'password' => 'very-long-passphrase-2026', 'password_confirmation' => 'very-long-passphrase-2026', 'role' => 'executor'])
            ->assertRedirect();
        $this->assertSame(User::CLIENT, User::where('email', 't@example.test')->first()->role);
    }
}
