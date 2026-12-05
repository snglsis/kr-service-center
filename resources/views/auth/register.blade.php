@extends('layouts.app')
@section('title', 'Реєстрація')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <div class="card shadow-sm"><div class="card-body">
        <h1 class="h4 mb-3">Реєстрація клієнта</h1>
        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <div class="mb-3"><label for="name" class="form-label">Ім’я</label>
                <input id="name" name="name" value="{{ old('name') }}" class="form-control" required></div>
            <div class="mb-3"><label for="email" class="form-label">Електронна пошта</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
            <div class="mb-3"><label for="password" class="form-label">Пароль (щонайменше 15 символів)</label>
                <input id="password" type="password" name="password" class="form-control" required aria-describedby="pwhelp">
                <div id="pwhelp" class="form-text">Довга фраза надійніша за складні символи.</div></div>
            <div class="mb-3"><label for="password_confirmation" class="form-label">Підтвердження пароля</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required></div>
            <button class="btn btn-primary" type="submit">Створити обліковий запис</button>
        </form>
    </div></div>
</div></div>
@endsection
