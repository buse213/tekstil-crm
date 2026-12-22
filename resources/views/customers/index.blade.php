@extends('layouts.app')
@section('title', 'Müşteriler')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Müşteriler</h1>
    <a href="{{ route('customers.create') }}" class="btn btn-primary">Yeni müşteri</a>
</div>

<form class="d-flex gap-2 mb-3">
    <input name="q" value="{{ $search }}" class="form-control" placeholder="Unvan veya vergi no" aria-label="Ara">
    <select name="status" class="form-select w-auto" aria-label="Durum">
        <option value="">Tüm durumlar</option>
        @foreach (\App\Models\Customer::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn btn-secondary">Ara</button>
</form>

<table class="table bg-white">
    <thead>
        <tr><th>Unvan</th><th>Şehir</th><th>Durum</th><th>Sorumlu</th></tr>
    </thead>
    <tbody>
        @forelse ($customers as $customer)
            <tr>
                <td><a href="{{ route('customers.show', $customer) }}">{{ $customer->company_name }}</a></td>
                <td>{{ $customer->city ?? '-' }}</td>
                <td>{{ \App\Models\Customer::STATUSES[$customer->status] }}</td>
                <td>{{ $customer->owner->name }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Müşteri bulunamadı.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $customers->links() }}
@endsection
