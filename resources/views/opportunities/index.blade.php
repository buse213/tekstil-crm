@extends('layouts.app')
@section('title', 'Fırsatlar')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Fırsatlar</h1>
    <a href="{{ route('opportunities.create') }}" class="btn btn-primary">Yeni fırsat</a>
</div>

<div class="d-flex gap-3 overflow-auto pb-3">
    @foreach (\App\Models\Opportunity::STAGES as $stage => $label)
        @php($items = $opportunities->get($stage, collect()))
        <section class="kanban-column bg-white border rounded p-2 flex-fill" data-stage="{{ $stage }}" style="min-width: 220px; min-height: 400px">
            <h2 class="h6 mb-1">{{ $label }} ({{ $items->count() }})</h2>
            <p class="small text-muted">{{ number_format((float) $items->sum('estimated_amount'), 2, ',', '.') }} TL</p>

            @foreach ($items as $opportunity)
                <div class="kanban-card card card-body p-2 mb-2" draggable="true" style="cursor: grab"
                     data-url="{{ route('opportunities.move', $opportunity) }}">
                    <a href="{{ route('opportunities.show', $opportunity) }}" draggable="false">{{ $opportunity->title }}</a>
                    <div class="small">{{ $opportunity->customer->company_name }}</div>
                    <div class="small fw-bold">{{ number_format((float) $opportunity->estimated_amount, 2, ',', '.') }} TL</div>
                    @if ($opportunity->expected_close_date)
                        <div class="small text-muted">Kapanış: {{ $opportunity->expected_close_date->format('d.m.Y') }}</div>
                    @endif
                </div>
            @endforeach
        </section>
    @endforeach
</div>

<script>
    let dragged = null;

    document.querySelectorAll('.kanban-card').forEach(card => {
        card.addEventListener('dragstart', () => dragged = card);
        card.addEventListener('dragend', () => dragged = null);
    });

    document.querySelectorAll('.kanban-column').forEach(column => {
        column.addEventListener('dragover', event => event.preventDefault());

        column.addEventListener('drop', async event => {
            event.preventDefault();
            const card = dragged;
            if (!card || card.closest('.kanban-column') === column) return;

            try {
                const response = await fetch(card.dataset.url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ stage: column.dataset.stage }),
                });
                if (!response.ok) throw new Error();
                location.reload(); // toplamlar da güncellensin
            } catch {
                alert('Aşama değiştirilemedi.');
            }
        });
    });
</script>
@endsection
