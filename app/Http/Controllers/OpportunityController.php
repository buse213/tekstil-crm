<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OpportunityController extends Controller
{
    public function index(Request $request)
    {
        $opportunities = Opportunity::with('customer')
            ->visibleTo($request->user())
            ->latest()
            ->get()
            ->groupBy('stage');

        return view('opportunities.index', compact('opportunities'));
    }

    public function create(Request $request)
    {
        return $this->form($request, new Opportunity([
            'customer_id' => $request->integer('customer_id') ?: null,
        ]));
    }

    public function store(Request $request)
    {
        $opportunity = Opportunity::create($this->validated($request));

        return redirect()->route('opportunities.show', $opportunity)->with('success', 'Fırsat eklendi.');
    }

    public function show(Opportunity $opportunity)
    {
        Gate::authorize('view', $opportunity->customer);

        return view('opportunities.show', [
            'opportunity' => $opportunity->load('samples', 'quotes'),
        ]);
    }

    public function edit(Request $request, Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);

        return $this->form($request, $opportunity);
    }

    public function update(Request $request, Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);
        $opportunity->update($this->validated($request));

        return redirect()->route('opportunities.show', $opportunity)->with('success', 'Fırsat güncellendi.');
    }

    // Kanban'da sürükle-bırak
    public function move(Request $request, Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);

        $opportunity->update($request->validate([
            'stage' => ['required', Rule::in(array_keys(Opportunity::STAGES))],
        ]));

        return response()->noContent();
    }

    public function destroy(Opportunity $opportunity)
    {
        Gate::authorize('delete', $opportunity->customer);

        if ($opportunity->quotes()->where('status', 'onaylandi')->exists()) {
            return back()->withErrors(['opportunity' => 'Onaylı teklifi olan fırsat silinemez.']);
        }

        $opportunity->delete();

        return redirect()->route('opportunities.index')->with('success', 'Fırsat silindi.');
    }

    private function form(Request $request, Opportunity $opportunity)
    {
        $customers = Customer::visibleTo($request->user())->orderBy('company_name')->get();

        return view('opportunities.form', compact('opportunity', 'customers'));
    }

    private function validated(Request $request): array
    {
        $user = $request->user();

        // Satışçı başkasının müşterisine fırsat açamaz
        $customerRule = Rule::exists('customers', 'id');
        if (! $user->isManager()) {
            $customerRule->where('user_id', $user->id);
        }

        return $request->validate([
            'customer_id' => ['required', $customerRule],
            'title' => ['required', 'string', 'max:255'],
            'stage' => ['required', Rule::in(array_keys(Opportunity::STAGES))],
            'estimated_amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'expected_close_date' => ['nullable', 'date'],
        ]);
    }
}
