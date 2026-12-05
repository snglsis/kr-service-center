@extends('layouts.app')
@section('title', $sr->request_number)
@php
    $u = auth()->user();
    $canWork = $u->can('work', $sr);
    $isOwner = $u->can('approve', $sr);
    $v = $sr->version;
@endphp
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h4 mb-0">Заявка {{ $sr->request_number }}
        <span class="badge text-bg-{{ $sr->statusBadge() }}">{{ $sr->statusLabel() }}</span></h1>
    <div class="d-flex gap-2">
        @if ($u->isReceptionist() && in_array($sr->status, [\App\Support\Status::NEW, \App\Support\Status::ASSIGNED]))
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('requests.edit', $sr->id) }}">Редагувати</a>@endif
        <a class="btn btn-link btn-sm" href="{{ route('requests.index') }}">До списку</a>
    </div>
</div>

<div class="row g-3">
<div class="col-lg-8">
    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6">Дані заявки</h2>
        <dl class="row mb-0">
            <dt class="col-sm-4">Клієнт</dt><dd class="col-sm-8">{{ $sr->client->name }}</dd>
            <dt class="col-sm-4">Обладнання</dt><dd class="col-sm-8">{{ $sr->equipment->title() }}@if($sr->equipment->serial_number) (S/N {{ $sr->equipment->serial_number }})@endif</dd>
            <dt class="col-sm-4">Опис несправності</dt><dd class="col-sm-8">{{ $sr->fault_description }}</dd>
            <dt class="col-sm-4">Виконавець</dt><dd class="col-sm-8">{{ optional(optional($sr->activeAssignment)->executor)->name ?? '—' }}</dd>
            <dt class="col-sm-4">Вартість</dt><dd class="col-sm-8">
                @if ($sr->final_cost !== null) остаточна: {{ number_format((float) $sr->final_cost, 2, ',', ' ') }} грн
                @elseif ($sr->estimated_cost !== null) попередня: {{ number_format((float) $sr->estimated_cost, 2, ',', ' ') }} грн
                @else — @endif</dd>
        </dl>
    </div></div>

    @if ($u->isReceptionist() && in_array($sr->status, [\App\Support\Status::NEW, \App\Support\Status::ASSIGNED, \App\Support\Status::DIAGNOSTICS]))
    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6">{{ $sr->status === \App\Support\Status::NEW ? 'Призначення виконавця' : 'Перепризначення виконавця' }}</h2>
        <form method="POST" action="{{ route('requests.assign', $sr->id) }}" class="row g-2">
            @csrf <input type="hidden" name="version" value="{{ $v }}">
            <div class="col-md-8"><label class="visually-hidden" for="executor_id">Виконавець</label>
                <select id="executor_id" name="executor_id" class="form-select" required>
                    <option value="">— оберіть виконавця —</option>
                    @foreach ($executors as $ex)<option value="{{ $ex->id }}">{{ $ex->name }}</option>@endforeach</select></div>
            <div class="col-md-4"><button class="btn btn-primary w-100" type="submit">Підтвердити</button></div>
        </form>
    </div></div>
    @endif

    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6">Діагностика</h2>
        @forelse ($sr->diagnoses as $d)
            <div class="border-bottom pb-2 mb-2"><div class="small text-muted">{{ $d->diagnosed_at->format('d.m.Y H:i') }} · {{ $d->executor->name }}</div>
                <p class="mb-1">{{ $d->description }}</p>@if($d->recommendation)<p class="mb-0 text-muted">Рекомендації: {{ $d->recommendation }}</p>@endif</div>
        @empty <p class="text-muted">Діагностику ще не внесено.</p> @endforelse

        @if ($canWork && $sr->status === \App\Support\Status::ASSIGNED)
            <form method="POST" action="{{ route('requests.diagnosis.start', $sr->id) }}">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <button class="btn btn-primary" type="submit">Розпочати діагностику</button></form>
        @endif
        @if ($canWork && $sr->status === \App\Support\Status::DIAGNOSTICS)
            <form method="POST" action="{{ route('requests.diagnosis.save', $sr->id) }}" class="mt-2">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <div class="mb-2"><label class="form-label" for="description">Результат діагностики</label><textarea id="description" name="description" rows="3" class="form-control" required>{{ old('description') }}</textarea></div>
                <div class="mb-2"><label class="form-label" for="recommendation">Рекомендації</label><textarea id="recommendation" name="recommendation" rows="2" class="form-control">{{ old('recommendation') }}</textarea></div>
                <button class="btn btn-outline-primary" type="submit">Зберегти діагностику</button></form>
        @endif
    </div></div>

    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6">Перелік робіт</h2>
        <div class="table-responsive"><table class="table table-sm align-middle">
            <thead><tr><th>Робота</th><th class="text-end">Кількість</th><th class="text-end">Ціна, грн</th><th class="text-end">Сума, грн</th><th>Рішення клієнта</th></tr></thead>
            <tbody>
            @forelse ($sr->works as $w)
                <tr><td>{{ $w->workType->name }}@if($w->description)<div class="small text-muted">{{ $w->description }}</div>@endif</td>
                    <td class="text-end">{{ $w->quantity }}</td><td class="text-end">{{ $w->unit_price }}</td><td class="text-end">{{ $w->total_price }}</td>
                    <td>{{ ['PENDING' => 'Очікує', 'APPROVED' => 'Погоджено', 'REJECTED' => 'Відхилено'][$w->approval_status] ?? $w->approval_status }}</td></tr>
            @empty <tr><td colspan="5" class="text-muted">Робіт ще не додано.</td></tr> @endforelse
            </tbody>
            @if ($sr->works->count())<tfoot><tr><th colspan="3" class="text-end">Разом</th>
                <th class="text-end">{{ App\Support\Money::sum($sr->works->where('approval_status', '!=', 'REJECTED')->pluck('total_price')) }}</th><th></th></tr></tfoot>@endif
        </table></div>

        @if ($canWork && in_array($sr->status, [\App\Support\Status::DIAGNOSTICS, \App\Support\Status::IN_PROGRESS]))
            <form method="POST" action="{{ route('requests.works.add', $sr->id) }}" class="row g-2 mb-3">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <div class="col-md-4"><label class="form-label" for="work_type_id">Вид роботи</label><select id="work_type_id" name="work_type_id" class="form-select" required>
                    <option value="">— оберіть —</option>@foreach ($workTypes as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ $t->base_price }} грн)</option>@endforeach</select></div>
                <div class="col-6 col-md-2"><label class="form-label" for="quantity">Кількість</label><input id="quantity" name="quantity" value="{{ old('quantity', '1') }}" class="form-control" required></div>
                <div class="col-6 col-md-2"><label class="form-label" for="unit_price">Ціна (за потреби)</label><input id="unit_price" name="unit_price" value="{{ old('unit_price') }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label" for="wdesc">Уточнення</label><input id="wdesc" name="description" value="{{ old('description') }}" class="form-control"></div>
                <div class="col-12"><button class="btn btn-outline-primary" type="submit">Додати роботу</button></div>
            </form>
            <form method="POST" action="{{ route('requests.submit', $sr->id) }}">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <button class="btn btn-warning" type="submit">Передати на погодження</button></form>
        @endif

        @if ($isOwner && $sr->status === \App\Support\Status::AWAITING)
            <div class="alert alert-warning mt-3 mb-0"><strong>Потрібне ваше рішення.</strong> Перегляньте перелік і вартість.
                <div class="d-flex gap-2 mt-2">
                    <form method="POST" action="{{ route('requests.works.approve', $sr->id) }}">@csrf <input type="hidden" name="version" value="{{ $v }}"><button class="btn btn-success" type="submit">Погодити</button></form>
                    <form method="POST" action="{{ route('requests.works.decline', $sr->id) }}">@csrf <input type="hidden" name="version" value="{{ $v }}"><button class="btn btn-outline-danger" type="submit">Відхилити</button></form>
                </div></div>
        @endif
        @if ($canWork && $sr->status === \App\Support\Status::APPROVED)
            <form method="POST" action="{{ route('requests.start-work', $sr->id) }}">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <button class="btn btn-primary" type="submit">Розпочати ремонт</button></form>
        @endif
    </div></div>

    <div class="card shadow-sm mb-3"><div class="card-body">
        <h2 class="h6">Результат виконання</h2>
        @if ($sr->executionResult)
            <p class="mb-1">{{ $sr->executionResult->result_description }}</p>
            <div class="small text-muted">{{ $sr->executionResult->performed_at->format('d.m.Y H:i') }}@if($sr->executionResult->notes) · {{ $sr->executionResult->notes }}@endif</div>
        @else <p class="text-muted">Результат ще не внесено.</p> @endif

        @if ($canWork && $sr->status === \App\Support\Status::IN_PROGRESS)
            <form method="POST" action="{{ route('requests.result', $sr->id) }}" class="mt-2">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <div class="mb-2"><label class="form-label" for="result_description">Опис виконаного ремонту</label><textarea id="result_description" name="result_description" rows="3" class="form-control" required>{{ old('result_description', optional($sr->executionResult)->result_description) }}</textarea></div>
                <div class="mb-2"><label class="form-label" for="notes">Примітки</label><input id="notes" name="notes" value="{{ old('notes') }}" class="form-control"></div>
                <button class="btn btn-outline-primary" type="submit">Зберегти результат</button></form>
            <form method="POST" action="{{ route('requests.complete', $sr->id) }}" class="mt-3">@csrf <input type="hidden" name="version" value="{{ $v }}">
                <button class="btn btn-success" type="submit">Завершити заявку</button></form>
        @endif
    </div></div>
</div>

<div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
        <h2 class="h6">Історія статусів</h2>
        <ol class="list-unstyled mb-0">
        @foreach ($sr->history as $h)
            <li class="mb-3 border-start ps-3">
                <div><strong>{{ $h->old_status ? App\Support\Status::label($h->old_status).' → ' : '' }}{{ App\Support\Status::label($h->new_status) }}</strong></div>
                <div class="small text-muted">{{ $h->changed_at->format('d.m.Y H:i') }} · {{ $h->author->name }}</div>
                @if ($h->comment)<div class="small">{{ $h->comment }}</div>@endif
            </li>
        @endforeach
        </ol>
    </div></div>
</div>
</div>
@endsection
