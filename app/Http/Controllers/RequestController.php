<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\StaleRecordException;
use App\Http\Requests\DiagnosisRequest;
use App\Http\Requests\ResultRequest;
use App\Http\Requests\StoreServiceRequestRequest;
use App\Http\Requests\UpdateServiceRequestRequest;
use App\Http\Requests\VersionRequest;
use App\Http\Requests\WorkItemRequest;
use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkType;
use App\Services\ApprovalService;
use App\Services\AssignmentService;
use App\Services\CompletionService;
use App\Services\DiagnosisService;
use App\Services\RequestService;
use App\Support\Status;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/** Тонкий контролер: приймає запит, перевіряє право й передає роботу сервісам. */
class RequestController extends Controller
{
    public function __construct(
        private RequestService $requests,
        private AssignmentService $assignments,
        private DiagnosisService $diagnosis,
        private ApprovalService $approvals,
        private CompletionService $completion,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('requests.index', [
            'items' => $this->requests->search($user, $request->only(['q', 'status', 'priority', 'executor_id'])),
            'executors' => $user->isClient() ? collect() : User::where('role', User::EXECUTOR)->orderBy('name')->get(),
            'filters' => $request->only(['q', 'status', 'priority', 'executor_id']),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', ServiceRequest::class);
        $user = $request->user();

        return view('requests.create', [
            'clients' => $user->isReceptionist() ? User::where('role', User::CLIENT)->orderBy('name')->get() : collect(),
            'equipment' => $user->isClient() ? Equipment::where('client_id', $user->id)->get() : Equipment::with('client')->get(),
        ]);
    }

    public function store(StoreServiceRequestRequest $request)
    {
        Gate::authorize('create', ServiceRequest::class);

        try {
            $sr = $this->requests->create($request->user(), $request->validated());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('requests.show', $sr)->with('success', 'Заявку створено.');
    }

    public function show(Request $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        $sr->load(['client', 'equipment', 'diagnoses.executor', 'works.workType', 'history.author',
            'activeAssignment.executor', 'executionResult']);

        return view('requests.show', [
            'sr' => $sr,
            'executors' => $request->user()->isReceptionist() ? User::where('role', User::EXECUTOR)->where('is_active', true)->get() : collect(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('update', $sr);

        return view('requests.edit', ['sr' => $sr]);
    }

    public function update(UpdateServiceRequestRequest $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('update', $sr);

        return $this->guarded($request, $sr, fn () => $this->requests->updateInitialData(
            $sr, $request->user(), $request->validated(), (int) $request->input('version')
        ), 'Зміни збережено.');
    }

    public function assign(Request $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('assign', $sr);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'executor_id' => ['required', 'integer']]);
        $executor = User::find($data['executor_id']);

        return $this->guarded($request, $sr, function () use ($sr, $executor, $data, $request) {
            if (! $executor) {
                throw new BusinessRuleException('Виконавця не знайдено.');
            }
            $this->assignments->assign($sr, $executor, (int) $data['version'], $request->user());
        }, 'Виконавця призначено.');
    }

    public function startDiagnosis(VersionRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->diagnosis->start($sr, (int) $request->version, $request->user()), 'Діагностику розпочато.');
    }

    public function saveDiagnosis(DiagnosisRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->diagnosis->saveDiagnosis(
            $sr, $request->validated(), (int) $request->version, $request->user()
        ), 'Діагностику збережено.');
    }

    public function addWork(WorkItemRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->diagnosis->addWork(
            $sr, $request->validated(), (int) $request->version, $request->user()
        ), 'Роботу додано.');
    }

    public function submit(VersionRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->diagnosis->submitForApproval($sr, (int) $request->version, $request->user()), 'Перелік робіт передано на погодження.');
    }

    public function approve(VersionRequest $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('approve', $sr);

        return $this->guarded($request, $sr, fn () => $this->approvals->approve($sr, (int) $request->version, $request->user()), 'Роботи погоджено.');
    }

    public function decline(VersionRequest $request, int $id)
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('approve', $sr);

        return $this->guarded($request, $sr, fn () => $this->approvals->decline($sr, (int) $request->version, $request->user()), 'Роботи відхилено.');
    }

    public function startWork(VersionRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->diagnosis->startWork($sr, (int) $request->version, $request->user()), 'Ремонт розпочато.');
    }

    public function saveResult(ResultRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->completion->saveResult(
            $sr, $request->validated(), (int) $request->version, $request->user()
        ), 'Результат збережено.');
    }

    public function complete(VersionRequest $request, int $id)
    {
        $sr = $this->workable($request, $id);

        return $this->guarded($request, $sr, fn () => $this->completion->complete($sr, (int) $request->version, $request->user()), 'Заявку завершено.');
    }

    /** 404 для об’єкта, про існування якого користувач не повинен знати (політика відмов, п. 3.8). */
    private function findVisible(Request $request, int $id): ServiceRequest
    {
        $sr = ServiceRequest::with('activeAssignment')->findOrFail($id);
        abort_unless(Gate::forUser($request->user())->allows('view', $sr), 404);

        return $sr;
    }

    /** Об’єкт доступний, але дія дозволена лише призначеному виконавцю (інакше 403). */
    private function workable(Request $request, int $id): ServiceRequest
    {
        $sr = $this->findVisible($request, $id);
        Gate::authorize('work', $sr);

        return $sr;
    }

    /** Єдина обробка помилок: бізнес-правило → повідомлення, конфлікт версії → 409. */
    private function guarded(Request $request, ServiceRequest $sr, Closure $action, string $success)
    {
        try {
            $action();
        } catch (StaleRecordException $e) {
            // Подія конфлікту версій фіксується без персональних даних і вмісту форм (п. 3.10).
            Log::info('Конфлікт версій запису', ['request_id' => $e->requestId, 'user_id' => $request->user()->id, 'route' => $request->route()?->getName()]);
            return response()->view('requests.conflict', [
                'sr' => ServiceRequest::with(['client', 'equipment'])->findOrFail($e->requestId),
                'input' => $request->except(['_token', '_method', 'version']),
                'message' => $e->getMessage(),
            ], 409);
        } catch (BusinessRuleException|InvalidTransitionException $e) {
            return redirect()->route('requests.show', $sr)->with('error', $e->getMessage());
        }

        return redirect()->route('requests.show', $sr)->with('success', $success);
    }
}
