@extends('layouts.app')
@section('title', 'Редагування заявки')
@section('content')
<h1 class="h4 mb-3">Редагування {{ $sr->request_number }}</h1>
<form method="POST" action="{{ route('requests.update', $sr->id) }}" class="card card-body shadow-sm" novalidate>
    @csrf
    @method('PATCH')
    <input type="hidden" name="version" value="{{ $sr->version }}">
    <div class="mb-3"><label for="fault" class="form-label">Опис несправності</label>
        <textarea id="fault" name="fault_description" rows="4" class="form-control" required>{{ old('fault_description', $sr->fault_description) }}</textarea></div>
    <div class="mb-3"><label for="priority" class="form-label">Пріоритет</label>
        <select id="priority" name="priority" class="form-select">
            @foreach (['normal' => 'Звичайний', 'low' => 'Низький', 'high' => 'Високий'] as $c => $l)<option value="{{ $c }}" @selected(old('priority', $sr->priority) === $c)>{{ $l }}</option>@endforeach</select></div>
    <div><button class="btn btn-primary" type="submit">Зберегти</button> <a class="btn btn-link" href="{{ route('requests.show', $sr->id) }}">Скасувати</a></div>
</form>
@endsection
