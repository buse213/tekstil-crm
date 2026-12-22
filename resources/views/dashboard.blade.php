@extends('layouts.app')
@section('title', 'Panel')

@section('content')
<h1 class="h3">Hoş geldin, {{ auth()->user()->name }}</h1>
<p>Rolün: {{ auth()->user()->isManager() ? 'Yönetici' : 'Satışçı' }}</p>
@endsection
