@extends('layouts.app')
@section('title', 'Panel')

@section('content')
<h1 class="h3 mb-3">Hoş geldin, {{ auth()->user()->name }}</h1>

<div class="row g-3 mb-4">
    @foreach ([
        'Müşteri' => $customerCount,
        "Açık fırsat ({$openCount})" => number_format($openAmount, 2, ',', '.').' TL',
        'Bu ay kazanılan' => number_format($wonThisMonth, 2, ',', '.').' TL',
        'Kazanma oranı' => $winRate === null ? '-' : "%{$winRate}",
    ] as $label => $value)
        <div class="col-6 col-lg-3">
            <div class="card card-body h-100">
                <div class="text-muted small">{{ $label }}</div>
                <div class="h5 mb-0">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-body h-100">
            <h2 class="h5">Aşamalara göre fırsatlar</h2>
            <p class="small text-muted">Tahmini tutarlar</p>
            @foreach (\App\Models\Opportunity::STAGES as $key => $label)
                @php($row = $stages->get($key))
                <div class="d-flex justify-content-between small">
                    <span>{{ $label }} ({{ $row->adet ?? 0 }})</span>
                    <span>{{ number_format((float) ($row->tutar ?? 0), 2, ',', '.') }} TL</span>
                </div>
                <div class="progress mb-3" style="height: 10px">
                    <div class="progress-bar" style="width: {{ round((float) ($row->tutar ?? 0) / $maxAmount * 100) }}%"></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-body h-100">
            <h2 class="h5">Hatırlatmalar</h2>
            <p class="small text-muted">Gecikenler ve önümüzdeki 7 gün</p>
            @forelse ($reminders as $activity)
                <div class="d-flex justify-content-between align-items-start border-top py-2">
                    <div>
                        <a href="{{ route('customers.show', $activity->customer) }}">{{ $activity->customer->company_name }}</a>
                        <div class="small">{{ \App\Models\Activity::TYPES[$activity->type] }}: {{ \Illuminate\Support\Str::limit($activity->description, 80) }}</div>
                        <div class="small {{ $activity->remind_at->lt(today()) ? 'text-danger fw-bold' : 'text-muted' }}">
                            {{ $activity->remind_at->format('d.m.Y') }}{{ $activity->remind_at->lt(today()) ? ' (gecikti)' : '' }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('activities.complete', $activity) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-outline-success">Tamamla</button>
                    </form>
                </div>
            @empty
                <p>Bekleyen hatırlatma yok.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
