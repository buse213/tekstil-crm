@extends('layouts.app')
@section('title', 'Kullanıcılar')

@section('content')
<h1 class="h3 mb-3">Kullanıcılar</h1>
<table class="table bg-white">
    <thead>
        <tr><th>Ad</th><th>E-posta</th><th>Rol</th><th>Durum</th></tr>
    </thead>
    <tbody>
        @foreach ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->isManager() ? 'Yönetici' : 'Satışçı' }}</td>
                <td>{{ $user->is_active ? 'Aktif' : 'Pasif' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endsection
