@extends('layouts.app')
@section('title', 'Заявки')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ auth()->user()->isClient() ? 'Мої заявки' : (auth()->user()->isExecutor() ? 'Мої завдання' : 'Усі заявки') }}</h1>
    @can('create', App\Models\ServiceRequest::class)<a class="btn btn-primary" href="{{ route('requests.create') }}">Нова заявка</a>@endcan
</div>
<form method="GET" class="row g-2 mb-3">
    <div class="col-12 col-md-4"><label class="visually-hidden" for="q">Пошук</label>
        <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Номер, клієнт, обладнання"></div>
    <div class="col-6 col-md-2"><label class="visually-hidden" for="status">Статус</label>
        <select id="status" name="status" class="form-select"><option value="">Усі статуси</option>
            @foreach (App\Support\Status::LABELS as $code => $label)
                <option value="{{ $code }}" @selected(($filters['status'] ?? '') === $code)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="visually-hidden" for="priority">Пріоритет</label>
        <select id="priority" name="priority" class="form-select"><option value="">Будь-який</option>
            @foreach (['low' => 'Низький', 'normal' => 'Звичайний', 'high' => 'Високий'] as $c => $l)
                <option value="{{ $c }}" @selected(($filters['priority'] ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
    @if (! auth()->user()->isClient())
    <div class="col-6 col-md-2"><label class="visually-hidden" for="executor_id">Виконавець</label>
        <select id="executor_id" name="executor_id" class="form-select"><option value="">Усі виконавці</option>
            @foreach ($executors as $ex)<option value="{{ $ex->id }}" @selected(($filters['executor_id'] ?? '') == $ex->id)>{{ $ex->name }}</option>@endforeach</select></div>
    @endif
    <div class="col-6 col-md-2"><button class="btn btn-outline-secondary w-100" type="submit">Знайти</button></div>
</form>
<div class="table-responsive card shadow-sm">
<table class="table table-hover align-middle mb-0">
    <thead><tr><th>Номер</th><th>Обладнання</th>@unless(auth()->user()->isClient())<th>Клієнт</th>@endunless<th>Виконавець</th><th>Статус</th><th>Створено</th></tr></thead>
    <tbody>
    @forelse ($items as $r)
        <tr>
            <td><a href="{{ route('requests.show', $r->id) }}">{{ $r->request_number }}</a></td>
            <td>{{ $r->equipment->title() }}</td>
            @unless(auth()->user()->isClient())<td>{{ $r->client->name }}</td>@endunless
            <td>{{ optional(optional($r->activeAssignment)->executor)->name ?? '—' }}</td>
            <td><span class="badge text-bg-{{ $r->statusBadge() }}">{{ $r->statusLabel() }}</span></td>
            <td>{{ $r->created_at->format('d.m.Y') }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-4">Заявок не знайдено.</td></tr>
    @endforelse
    </tbody>
</table></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
