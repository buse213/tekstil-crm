@extends('layouts.app')
@section('title', $quote->exists ? 'Teklif düzenle' : 'Yeni teklif')

@php
    $items = array_values(old('items', $quote->items->map->only(['sku', 'product', 'quantity', 'unit', 'unit_price'])->all()));
@endphp

@section('content')
<h1 class="h3">{{ $quote->exists ? $quote->quote_number : 'Yeni teklif' }}</h1>
<p class="text-muted">{{ $opportunity->customer->company_name }} / {{ $opportunity->title }}</p>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if ($products === [])
    <div class="alert alert-warning">ERP ürün listesi alınamadı. SKU'yu elle yazabilirsin.</div>
@endif

<form method="POST" class="card card-body"
      action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store', $opportunity) }}">
    @csrf
    @if ($quote->exists)
        @method('PUT')
    @endif

    <div class="row mb-3">
        <div class="col">
            <label for="currency" class="form-label">Para birimi</label>
            <select id="currency" name="currency" class="form-select">
                @foreach (\App\Models\Quote::CURRENCIES as $currency)
                    <option @selected(old('currency', $quote->currency) === $currency)>{{ $currency }}</option>
                @endforeach
            </select>
        </div>
        <div class="col">
            <label for="valid_until" class="form-label">Geçerlilik tarihi</label>
            <input id="valid_until" type="date" name="valid_until" value="{{ old('valid_until', $quote->valid_until?->format('Y-m-d')) }}" class="form-control" required>
        </div>
    </div>

    <table class="table">
        <thead>
            <tr><th>SKU</th><th>Ürün</th><th>Miktar</th><th>Birim</th><th>Birim fiyat (KDV hariç)</th><th></th></tr>
        </thead>
        <tbody id="items"></tbody>
    </table>

    <div class="d-flex gap-2">
        <button type="button" id="add-item" class="btn btn-outline-secondary">Kalem ekle</button>
        <button class="btn btn-primary">Kaydet</button>
    </div>
</form>

<datalist id="erp-products">
    @foreach ($products as $product)
        <option value="{{ $product['sku'] }}">{{ $product['name'] }}</option>
    @endforeach
</datalist>

<template id="item-row">
    <tr>
        <td><input data-field="sku" list="erp-products" class="form-control" aria-label="SKU" autocomplete="off"></td>
        <td><input data-field="product" class="form-control" aria-label="Ürün" required></td>
        <td><input data-field="quantity" type="number" step="0.01" min="0.01" class="form-control" aria-label="Miktar" required></td>
        <td>
            <select data-field="unit" class="form-select" aria-label="Birim">
                @foreach (\App\Models\QuoteItem::UNITS as $unit)
                    <option>{{ $unit }}</option>
                @endforeach
            </select>
        </td>
        <td><input data-field="unit_price" type="number" step="0.01" min="0" class="form-control" aria-label="Birim fiyat" required></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger remove-item">Sil</button></td>
    </tr>
</template>

<script>
    const body = document.getElementById('items');
    const template = document.getElementById('item-row');
    const existing = @json($items);
    const products = @json($products);
    let index = 0;

    function addRow(data = {}) {
        const row = template.content.firstElementChild.cloneNode(true);

        row.querySelectorAll('[data-field]').forEach(input => {
            const field = input.dataset.field;
            input.name = `items[${index}][${field}]`;
            if (data[field] != null) input.value = data[field];
        });

        // SKU seçilince ürün bilgisi ERP'den dolsun
        const field = name => row.querySelector(`[data-field="${name}"]`);
        field('sku').addEventListener('change', event => {
            const product = products.find(item => item.sku === event.target.value);
            if (!product) return;
            field('product').value = product.name;
            field('unit').value = 'adet';
            field('unit_price').value = product.price;
        });

        row.querySelector('.remove-item').addEventListener('click', () => {
            if (body.children.length > 1) row.remove();
        });

        body.appendChild(row);
        index++;
    }

    document.getElementById('add-item').addEventListener('click', () => addRow());
    existing.length ? existing.forEach(item => addRow(item)) : addRow();
</script>
@endsection
