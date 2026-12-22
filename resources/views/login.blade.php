@extends('layouts.app')
@section('title', 'Giriş')

@section('content')
<div class="card mx-auto mt-5" style="max-width: 400px">
    <div class="card-body">
        <h1 class="h4 mb-3">{{ config('app.name') }}</h1>

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label for="email" class="form-label">E-posta</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control mb-3" required autofocus>

            <label for="password" class="form-label">Şifre</label>
            <input id="password" type="password" name="password" class="form-control mb-3" required>

            <button class="btn btn-primary w-100">Giriş yap</button>
        </form>
    </div>
</div>
@endsection
