@extends('layouts.app')
@section('title', $customer->exists ? 'Müşteri düzenle' : 'Yeni müşteri')

@section('content')
<h1 class="h3 mb-3">{{ $customer->exists ? 'Müşteri düzenle' : 'Yeni müşteri' }}</h1>

@if ($errors->any())
    <div class="alert alert-danger">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<form method="POST" class="card card-body" style="max-width: 600px"
      action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
    @csrf
    @if ($customer->exists)
        @method('PUT')
    @endif

    <label for="company_name" class="form-label">Unvan</label>
    <input id="company_name" name="company_name" value="{{ old('company_name', $customer->company_name) }}" class="form-control mb-3" required>

    <label for="tax_number" class="form-label">Vergi no</label>
    <input id="tax_number" name="tax_number" value="{{ old('tax_number', $customer->tax_number) }}" class="form-control mb-3" maxlength="11">

    <label for="city" class="form-label">Şehir</label>
    <input id="city" name="city" value="{{ old('city', $customer->city) }}" class="form-control mb-3">

    <label for="status" class="form-label">Durum</label>
    <select id="status" name="status" class="form-select mb-3">
        @foreach (\App\Models\Customer::STATUSES as $key => $label)
            <option value="{{ $key }}" @selected(old('status', $customer->status) === $key)>{{ $label }}</option>
        @endforeach
    </select>

    @if (auth()->user()->isManager())
        <label for="user_id" class="form-label">Sorumlu</label>
        <select id="user_id" name="user_id" class="form-select mb-3">
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((int) old('user_id', $customer->user_id) === $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
    @endif

    <button class="btn btn-primary">Kaydet</button>
</form>
@endsection
