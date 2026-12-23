@extends('layouts.app')
@section('title', $quote->quote_number)

@section('content')
<div class="d-flex gap-2 mb-3">
    <h1 class="h3 me-auto">{{ $quote->quote_number }}</h1>

    @if ($quote->isDraft())
        <a href="{{ route('quotes.edit', $quote) }}" class="btn btn-secondary">Düzenle</a>
        <form method="POST" action="{{ route('quotes.destroy', $quote) }}" onsubmit="return confirm('Teklif silinsin mi?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Sil</button>
        </form>
    @endif

    @foreach ($quote->nextStatuses() as $status)
        <form method="POST" action="{{ route('quotes.status', $quote) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="{{ $status }}">
            <button class="btn btn-{{ $status === 'reddedildi' ? 'danger' : 'success' }}">{{ \App\Models\Quote::STATUSES[$status] }} yap</button>
        </form>
    @endforeach

    @if ($quote->status === 'onaylandi' && ! $quote->erp_order_no)
        <form method="POST" action="{{ route('quotes.erp', $quote) }}">
            @csrf
            <button class="btn btn-primary">ERP'ye gönder</button>
        </form>
    @endif
</div>

@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card card-body mb-4">
    <div>Müşteri: {{ $quote->opportunity->customer->company_name }}</div>
    <div>Fırsat: <a href="{{ route('opportunities.show', $quote->opportunity) }}">{{ $quote->opportunity->title }}</a></div>
    <div>Durum: {{ \App\Models\Quote::STATUSES[$quote->status] }}</div>
    <div>Geçerlilik: {{ $quote->valid_until->format('d.m.Y') }}</div>
    @if ($quote->erp_order_no)
        <div>ERP sipariş no: <strong>{{ $quote->erp_order_no }}</strong></div>
    @endif
</div>

<table class="table bg-white">
    <thead>
        <tr><th>SKU</th><th>Ürün</th><th>Miktar</th><th>Birim fiyat</th><th>Tutar</th></tr>
    </thead>
    <tbody>
        @foreach ($quote->items as $item)
            <tr>
                <td>{{ $item->sku ?? '-' }}</td>
                <td>{{ $item->product }}</td>
                <td>{{ number_format((float) $item->quantity, 2, ',', '.') }} {{ $item->unit }}</td>
                <td>{{ number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                <td>{{ number_format($item->lineTotal(), 2, ',', '.') }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="4">Toplam (KDV hariç)</th>
            <th>{{ number_format((float) $quote->total, 2, ',', '.') }} {{ $quote->currency }}</th>
        </tr>
    </tfoot>
</table>
@endsection
