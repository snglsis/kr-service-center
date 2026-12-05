<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Сервісний центр') — облік заявок</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('requests.index') }}">Сервісний центр</a>
        @auth
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Меню">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="nav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ route('requests.index') }}">
                        {{ auth()->user()->isClient() ? 'Мої заявки' : (auth()->user()->isExecutor() ? 'Мої завдання' : 'Усі заявки') }}</a></li>
                    @can('create', App\Models\ServiceRequest::class)
                        <li class="nav-item"><a class="nav-link" href="{{ route('requests.create') }}">Нова заявка</a></li>
                    @endcan
                </ul>
                <span class="navbar-text me-3">{{ auth()->user()->name }} · {{ auth()->user()->roleLabel() }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-outline-light btn-sm" type="submit">Вийти</button>
                </form>
            </div>
        @endauth
    </div>
</nav>
<main class="container pb-5">
    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Блокування кнопки після надсилання форми — зручність; визначальним є серверне правило (п. 4.5).
    document.querySelectorAll('form').forEach(f => f.addEventListener('submit', () => {
        f.querySelectorAll('button[type=submit]').forEach(b => { b.disabled = true; });
    }));
</script>
</body>
</html>
