@extends('layouts.app')
@section('title', 'Конфлікт версій')
@section('content')
<div class="alert alert-warning" role="alert">
    <h1 class="h5">Конфлікт одночасного редагування</h1>
    <p class="mb-0">{{ $message }}</p>
</div>
<div class="row g-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-header">Актуальні дані (версія {{ $sr->version }})</div>
        <div class="card-body">
            <dl class="mb-0">
                <dt>Номер</dt><dd>{{ $sr->request_number }}</dd>
                <dt>Статус</dt><dd><span class="badge text-bg-{{ $sr->statusBadge() }}">{{ $sr->statusLabel() }}</span></dd>
                <dt>Опис несправності</dt><dd>{{ $sr->fault_description }}</dd>
                <dt>Пріоритет</dt><dd>{{ $sr->priority }}</dd>
            </dl></div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-header">Ваші неприйняті зміни</div>
        <div class="card-body">
            @forelse ($input as $key => $value)
                <dt class="small text-muted">{{ $key }}</dt><dd>{{ is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value }}</dd>
            @empty <p class="text-muted mb-0">Немає даних.</p> @endforelse
        </div></div></div>
</div>
<p class="mt-3"><a class="btn btn-primary" href="{{ route('requests.show', $sr->id) }}">Завантажити актуальні дані</a></p>
@endsection
