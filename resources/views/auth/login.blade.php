@extends('layouts.app')
@section('title', 'Вхід')
@section('content')
<div class="row justify-content-center"><div class="col-md-5">
    <div class="card shadow-sm"><div class="card-body">
        <h1 class="h4 mb-3">Вхід до системи</h1>
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <div class="mb-3"><label for="email" class="form-label">Електронна пошта</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
            <div class="mb-3"><label for="password" class="form-label">Пароль</label>
                <input id="password" type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Запам’ятати мене</label></div>
            <button class="btn btn-primary w-100" type="submit">Увійти</button>
        </form>
        <p class="mt-3 mb-0 small">Немає облікового запису? <a href="{{ route('register') }}">Зареєструватися</a></p>
    </div></div>
</div></div>
@endsection
