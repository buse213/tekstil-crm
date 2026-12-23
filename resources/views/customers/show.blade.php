@extends('layouts.app')
@section('title', $customer->company_name)

@section('content')
<div class="d-flex gap-2 mb-3">
    <h1 class="h3 me-auto">{{ $customer->company_name }}</h1>
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary">Düzenle</a>
    @can('delete', $customer)
        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Müşteri, kişileri ve fırsatları silinsin mi?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-danger">Sil</button>
        </form>
    @endcan
</div>

<div class="card card-body mb-4">
    <div>Vergi no: {{ $customer->tax_number ?? '-' }}</div>
    <div>Şehir: {{ $customer->city ?? '-' }}</div>
    <div>Durum: {{ \App\Models\Customer::STATUSES[$customer->status] }}</div>
    <div>Sorumlu: {{ $customer->owner->name }}</div>
</div>

<div class="d-flex justify-content-between mb-2">
    <h2 class="h5">Fırsatlar</h2>
    <a href="{{ route('opportunities.create', ['customer_id' => $customer->id]) }}" class="btn btn-sm btn-primary">Fırsat ekle</a>
</div>
<table class="table bg-white mb-4">
    <thead>
        <tr><th>Başlık</th><th>Aşama</th><th>Tahmini tutar</th></tr>
    </thead>
    <tbody>
        @forelse ($customer->opportunities as $opportunity)
            <tr>
                <td><a href="{{ route('opportunities.edit', $opportunity) }}">{{ $opportunity->title }}</a></td>
                <td>{{ \App\Models\Opportunity::STAGES[$opportunity->stage] }}</td>
                <td>{{ number_format((float) $opportunity->estimated_amount, 2, ',', '.') }} TL</td>
            </tr>
        @empty
            <tr><td colspan="3">Henüz fırsat yok.</td></tr>
        @endforelse
    </tbody>
</table>

<h2 class="h5">İlgili kişiler</h2>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<table class="table bg-white">
    <thead>
        <tr><th>Ad</th><th>Görev</th><th>Telefon</th><th>E-posta</th><th></th></tr>
    </thead>
    <tbody>
        @forelse ($customer->contacts as $contact)
            <tr>
                <td>{{ $contact->name }}</td>
                <td>{{ $contact->title ?? '-' }}</td>
                <td>{{ $contact->phone ?? '-' }}</td>
                <td>{{ $contact->email ?? '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('contacts.destroy', $contact) }}" onsubmit="return confirm('Kişi silinsin mi?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Sil</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Henüz kişi yok.</td></tr>
        @endforelse
    </tbody>
</table>

<form method="POST" action="{{ route('contacts.store', $customer) }}" class="d-flex gap-2">
    @csrf
    <input name="name" value="{{ old('name') }}" class="form-control" placeholder="Ad soyad" aria-label="Ad soyad" required>
    <input name="title" value="{{ old('title') }}" class="form-control" placeholder="Görev" aria-label="Görev">
    <input name="phone" value="{{ old('phone') }}" class="form-control" placeholder="Telefon" aria-label="Telefon">
    <input name="email" type="email" value="{{ old('email') }}" class="form-control" placeholder="E-posta" aria-label="E-posta">
    <button class="btn btn-primary">Ekle</button>
</form>
@endsection
