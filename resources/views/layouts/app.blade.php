<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    @auth
        <nav class="navbar navbar-dark bg-dark navbar-expand px-3 mb-4">
            <a class="navbar-brand" href="{{ route('dashboard') }}">{{ config('app.name') }}</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="{{ route('dashboard') }}">Panel</a>
                <a class="nav-link" href="{{ route('customers.index') }}">Müşteriler</a>
                <a class="nav-link" href="{{ route('opportunities.index') }}">Fırsatlar</a>
                @if (auth()->user()->isManager())
                    <a class="nav-link" href="{{ route('users.index') }}">Kullanıcılar</a>
                @endif
            </div>
            <span class="text-white me-3">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-light">Çıkış</button>
            </form>
        </nav>
    @endauth

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
