@extends('layouts.app')
@section('title', $opportunity->title)

@section('content')
<div class="d-flex gap-2 mb-3">
    <h1 class="h3 me-auto">{{ $opportunity->title }}</h1>
    <a href="{{ route('opportunities.edit', $opportunity) }}" class="btn btn-secondary">Düzenle</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card card-body mb-4">
    <div>Müşteri: <a href="{{ route('customers.show', $opportunity->customer) }}">{{ $opportunity->customer->company_name }}</a></div>
    <div>Aşama: {{ \App\Models\Opportunity::STAGES[$opportunity->stage] }}</div>
    <div>Tahmini tutar: {{ number_format((float) $opportunity->estimated_amount, 2, ',', '.') }} TL</div>
</div>

<h2 class="h5">Numuneler</h2>
<table class="table bg-white">
    <thead>
        <tr><th>Kumaş</th><th>Renk</th><th>Durum</th><th>Gönderim</th><th></th></tr>
    </thead>
    <tbody>
        @forelse ($opportunity->samples as $sample)
            <tr>
                <td>{{ $sample->fabric }}</td>
                <td>{{ $sample->color ?? '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('samples.update', $sample) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="form-select form-select-sm" aria-label="Numune durumu" onchange="this.form.submit()">
                            @foreach (\App\Models\Sample::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($sample->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </td>
                <td>{{ $sample->sent_at?->format('d.m.Y') ?? '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('samples.destroy', $sample) }}" onsubmit="return confirm('Numune silinsin mi?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Sil</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Henüz numune yok.</td></tr>
        @endforelse
    </tbody>
</table>

<form method="POST" action="{{ route('samples.store', $opportunity) }}" class="d-flex gap-2 mb-4">
    @csrf
    <input name="fabric" value="{{ old('fabric') }}" class="form-control" placeholder="Kumaş" aria-label="Kumaş" required>
    <input name="color" value="{{ old('color') }}" class="form-control" placeholder="Renk" aria-label="Renk">
    <button class="btn btn-primary">Ekle</button>
</form>

<div class="d-flex justify-content-between mb-2">
    <h2 class="h5">Teklifler</h2>
    <a href="{{ route('quotes.create', $opportunity) }}" class="btn btn-sm btn-primary">Teklif hazırla</a>
</div>
<table class="table bg-white">
    <thead>
        <tr><th>Teklif no</th><th>Durum</th><th>Geçerlilik</th><th>Toplam</th></tr>
    </thead>
    <tbody>
        @forelse ($opportunity->quotes as $quote)
            <tr>
                <td><a href="{{ route('quotes.show', $quote) }}">{{ $quote->quote_number }}</a></td>
                <td>{{ \App\Models\Quote::STATUSES[$quote->status] }}</td>
                <td>{{ $quote->valid_until->format('d.m.Y') }}</td>
                <td>{{ number_format((float) $quote->total, 2, ',', '.') }} {{ $quote->currency }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Henüz teklif yok.</td></tr>
        @endforelse
    </tbody>
</table>
@endsection
