@extends('layouts.app')

@section('content')
    <h1 class="h3">Selamat datang, {{ auth()->user()->name }}</h1>
    <p>Dashboard grafik akan dibuat di langkah berikutnya.</p>
@endsection
