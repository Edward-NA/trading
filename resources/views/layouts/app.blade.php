<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Perdagangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    @auth
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <div class="d-flex gap-3 align-items-center">
                <a class="navbar-brand" href="{{ route('dashboard') }}">Data Perdagangan</a>
                <a class="nav-link text-white" href="{{ route('data.index') }}">Data</a>
                {{-- Menu disembunyikan sesuai role. Pengaman aslinya tetap di middleware. --}}
                @if (auth()->user()->role === 'operator')
                    <a class="nav-link text-white" href="{{ route('operator.input') }}">Input Data</a>
                    <a class="nav-link text-white" href="{{ route('operator.submissions') }}">Ajuan Saya</a>
                @endif
                @if (auth()->user()->role === 'verifikator')
                    <a class="nav-link text-white" href="{{ route('verifikator.queue') }}">Verifikasi</a>
                @endif
            </div>
            <form method="POST" action="{{ route('logout') }}" class="d-flex gap-2 align-items-center">
                @csrf
                <span class="text-white-50">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <button class="btn btn-outline-light btn-sm">Logout</button>
            </form>
        </div>
    </nav>
    @endauth

    <main class="container">
        @if (session('ok'))
            <div class="alert alert-success">{{ session('ok') }}</div>
        @endif
        @auth
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
        @endauth
        @yield('content')
    </main>
</body>
</html>
