<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Services\ErpClient;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuoteController extends Controller
{
    public function __construct(private ErpClient $erp)
    {
    }

    public function create(Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);
        $quote = new Quote(['valid_until' => today()->addDays(15)]);

        return $this->form($quote, $opportunity);
    }

    public function store(Request $request, Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);

        $quote = new Quote();
        $quote->opportunity()->associate($opportunity);
        $this->save($request, $quote);

        return redirect()->route('quotes.show', $quote)->with('success', 'Teklif oluşturuldu.');
    }

    public function show(Quote $quote)
    {
        Gate::authorize('view', $quote->opportunity->customer);

        return view('quotes.show', ['quote' => $quote->load('items')]);
    }

    public function edit(Quote $quote)
    {
        $this->authorizeDraft($quote);

        return $this->form($quote, $quote->opportunity);
    }

    public function update(Request $request, Quote $quote)
    {
        $this->authorizeDraft($quote);
        $this->save($request, $quote);

        return redirect()->route('quotes.show', $quote)->with('success', 'Teklif güncellendi.');
    }

    public function status(Request $request, Quote $quote)
    {
        Gate::authorize('update', $quote->opportunity->customer);

        DB::transaction(function () use ($request, $quote) {
            // Aynı anda iki onay gelmesin diye fırsatı kilitle
            $opportunity = $quote->opportunity()->lockForUpdate()->first();
            $quote->refresh();

            $status = $request->validate([
                'status' => ['required', Rule::in($quote->nextStatuses())],
            ])['status'];

            if ($status === 'onaylandi' && $opportunity->quotes()->where('status', 'onaylandi')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Bu fırsatın zaten onaylı bir teklifi var.',
                ]);
            }

            $quote->status = $status;
            $quote->save();

            if ($status === 'onaylandi') {
                $opportunity->update(['stage' => 'kazanildi']);
            } elseif ($status === 'gonderildi' && in_array($opportunity->stage, ['yeni', 'gorusme'], true)) {
                $opportunity->update(['stage' => 'teklif']);
            }
        });

        return back()->with('success', 'Teklif durumu güncellendi.');
    }

    public function sendToErp(Quote $quote)
    {
        Gate::authorize('update', $quote->opportunity->customer);

        if (! $quote->erp_order_no) {
            try {
                $quote->erp_order_no = $this->erp->createOrder($quote);
            } catch (DomainException $e) {
                return back()->withErrors(['erp' => $e->getMessage()]);
            }

            $quote->save();
        }

        return back()->with('success', "ERP siparişi: {$quote->erp_order_no}");
    }

    public function destroy(Quote $quote)
    {
        $this->authorizeDraft($quote);
        $quote->delete();

        return redirect()->route('opportunities.show', $quote->opportunity_id)->with('success', 'Teklif silindi.');
    }

    private function form(Quote $quote, Opportunity $opportunity)
    {
        $products = $this->erp->products();

        return view('quotes.form', compact('quote', 'opportunity', 'products'));
    }

    private function authorizeDraft(Quote $quote): void
    {
        Gate::authorize('update', $quote->opportunity->customer);
        abort_unless($quote->isDraft(), 403, 'Yalnızca taslak teklif değiştirilebilir.');
    }

    private function save(Request $request, Quote $quote): void
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(Quote::CURRENCIES)],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.sku' => ['nullable', 'string', 'max:50'],
            'items.*.product' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.unit' => ['required', Rule::in(QuoteItem::UNITS)],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999'],
        ]);

        DB::transaction(function () use ($quote, $data) {
            $quote->fill($data)->save();

            $quote->items()->delete();
            $items = $quote->items()->createMany($data['items']);

            // Toplam tarayıcıdan alınmaz, sunucuda hesaplanır
            $quote->total = $items->sum(fn (QuoteItem $item) => $item->lineTotal());
            $quote->quote_number ??= sprintf('TKL-%s-%04d', now()->year, $quote->id);
            $quote->save();
        });
    }
}
