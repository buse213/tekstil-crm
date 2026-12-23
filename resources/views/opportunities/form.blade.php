@extends('layouts.app')
@section('title', $opportunity->exists ? 'Fırsat düzenle' : 'Yeni fırsat')

@section('content')
<h1 class="h3 mb-3">{{ $opportunity->exists ? 'Fırsat düzenle' : 'Yeni fırsat' }}</h1>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@if ($customers->isEmpty())
    <div class="alert alert-warning">Önce bir <a href="{{ route('customers.create') }}">müşteri ekle</a>.</div>
@endif

<form method="POST" class="card card-body mb-3" style="max-width: 600px"
      action="{{ $opportunity->exists ? route('opportunities.update', $opportunity) : route('opportunities.store') }}">
    @csrf
    @if ($opportunity->exists)
        @method('PUT')
    @endif

    <label for="customer_id" class="form-label">Müşteri</label>
    <select id="customer_id" name="customer_id" class="form-select mb-3" required>
        <option value="">Seç</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected((int) old('customer_id', $opportunity->customer_id) === $customer->id)>{{ $customer->company_name }}</option>
        @endforeach
    </select>

    <label for="title" class="form-label">Başlık</label>
    <input id="title" name="title" value="{{ old('title', $opportunity->title) }}" class="form-control mb-3" placeholder="Örn. 5.000 m pamuklu kumaş" required>

    <label for="stage" class="form-label">Aşama</label>
    <select id="stage" name="stage" class="form-select mb-3">
        @foreach (\App\Models\Opportunity::STAGES as $key => $label)
            <option value="{{ $key }}" @selected(old('stage', $opportunity->stage) === $key)>{{ $label }}</option>
        @endforeach
    </select>

    <label for="estimated_amount" class="form-label">Tahmini tutar (TL)</label>
    <input id="estimated_amount" type="number" step="0.01" min="0" name="estimated_amount" value="{{ old('estimated_amount', $opportunity->estimated_amount) }}" class="form-control mb-3" required>

    <label for="expected_close_date" class="form-label">Tahmini kapanış</label>
    <input id="expected_close_date" type="date" name="expected_close_date" value="{{ old('expected_close_date', $opportunity->expected_close_date?->format('Y-m-d')) }}" class="form-control mb-3">

    <button class="btn btn-primary">Kaydet</button>
</form>

@if ($opportunity->exists && auth()->user()->isManager())
    <form method="POST" action="{{ route('opportunities.destroy', $opportunity) }}" onsubmit="return confirm('Fırsat silinsin mi?')">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger">Fırsatı sil</button>
    </form>
@endif
@endsection
