@extends('layouts.app')

@section('content')
<div class="card mx-auto mt-5" style="max-width: 380px">
    <div class="card-body">
        <h1 class="h4 mb-3">Login</h1>

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-3" type="password" id="password" name="password" required>

            <button class="btn btn-dark w-100">Masuk</button>
        </form>
    </div>
</div>
@endsection
