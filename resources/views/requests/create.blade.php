@extends('layouts.app')
@section('title', 'Нова заявка')
@section('content')
<h1 class="h4 mb-3">Нова заявка</h1>
<form method="POST" action="{{ route('requests.store') }}" class="card card-body shadow-sm" novalidate>
    @csrf
    @if (auth()->user()->isReceptionist())
    <div class="mb-3"><label for="client_id" class="form-label">Клієнт</label>
        <select id="client_id" name="client_id" class="form-select" required><option value="">— оберіть —</option>
            @foreach ($clients as $c)<option value="{{ $c->id }}" @selected(old('client_id') == $c->id)>{{ $c->name }} ({{ $c->email }})</option>@endforeach</select></div>
    @endif
    <div class="mb-3"><label for="equipment_id" class="form-label">Наявне обладнання</label>
        <select id="equipment_id" name="equipment_id" class="form-select"><option value="">— нове обладнання —</option>
            @foreach ($equipment as $e)<option value="{{ $e->id }}" @selected(old('equipment_id') == $e->id)>{{ $e->title() }}@if(isset($e->client)) — {{ $e->client->name }}@endif</option>@endforeach</select>
        <div class="form-text">Якщо обладнання нове, заповніть поля нижче.</div></div>
    <div class="row g-2 mb-3">
        <div class="col-md-3"><label for="type" class="form-label">Тип</label><input id="type" name="type" value="{{ old('type') }}" class="form-control" placeholder="Ноутбук"></div>
        <div class="col-md-3"><label for="brand" class="form-label">Виробник</label><input id="brand" name="brand" value="{{ old('brand') }}" class="form-control"></div>
        <div class="col-md-3"><label for="model" class="form-label">Модель</label><input id="model" name="model" value="{{ old('model') }}" class="form-control"></div>
        <div class="col-md-3"><label for="serial_number" class="form-label">Серійний номер</label><input id="serial_number" name="serial_number" value="{{ old('serial_number') }}" class="form-control"></div>
    </div>
    <div class="mb-3"><label for="fault_description" class="form-label">Опис несправності</label>
        <textarea id="fault_description" name="fault_description" rows="4" class="form-control" required>{{ old('fault_description') }}</textarea></div>
    <div class="mb-3"><label for="priority" class="form-label">Пріоритет</label>
        <select id="priority" name="priority" class="form-select">
            @foreach (['normal' => 'Звичайний', 'low' => 'Низький', 'high' => 'Високий'] as $c => $l)<option value="{{ $c }}" @selected(old('priority') === $c)>{{ $l }}</option>@endforeach</select></div>
    <div><button class="btn btn-primary" type="submit">Створити заявку</button> <a class="btn btn-link" href="{{ route('requests.index') }}">Скасувати</a></div>
</form>
@endsection
