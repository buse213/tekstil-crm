<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();

        $customers = Customer::with('owner')
            ->visibleTo($request->user())
            ->when($search !== '', fn ($query) => $query->where(
                fn ($q) => $q->where('company_name', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%")
            ))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('company_name')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search', 'status'));
    }

    public function create()
    {
        return $this->form(new Customer());
    }

    public function store(Request $request)
    {
        $customer = new Customer();
        $this->save($request, $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Müşteri eklendi.');
    }

    public function show(Customer $customer)
    {
        Gate::authorize('view', $customer);

        return view('customers.show', [
            'customer' => $customer->load('owner', 'contacts'),
        ]);
    }

    public function edit(Customer $customer)
    {
        Gate::authorize('update', $customer);

        return $this->form($customer);
    }

    public function update(Request $request, Customer $customer)
    {
        Gate::authorize('update', $customer);
        $this->save($request, $customer);

        return redirect()->route('customers.show', $customer)->with('success', 'Müşteri güncellendi.');
    }

    public function destroy(Customer $customer)
    {
        Gate::authorize('delete', $customer);

        // Teklif silinirse ERP'deki sipariş karşılıksız kalır
        $hasApprovedQuote = $customer->opportunities()
            ->whereHas('quotes', fn ($query) => $query->where('status', 'onaylandi'))
            ->exists();

        if ($hasApprovedQuote) {
            return back()->withErrors(['customer' => 'Onaylı teklifi olan müşteri silinemez. Durumunu Pasif yapabilirsin.']);
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Müşteri silindi.');
    }

    private function form(Customer $customer)
    {
        $users = User::where('is_active', true)
            ->orWhere('id', $customer->user_id)
            ->orderBy('name')
            ->get();

        return view('customers.form', compact('customer', 'users'));
    }

    private function save(Request $request, Customer $customer): void
    {
        $isManager = $request->user()->isManager();

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'tax_number' => ['nullable', 'regex:/^\d{10,11}$/', Rule::unique('customers')->ignore($customer->id)],
            'city' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(Customer::STATUSES))],
            'user_id' => $isManager ? ['required', 'exists:users,id'] : ['exclude'],
        ], [
            'tax_number.regex' => 'Vergi no 10 veya 11 haneli olmalı.',
            'tax_number.unique' => 'Bu vergi no ile kayıtlı bir müşteri var.',
        ]);

        $customer->fill($data);

        if ($isManager) {
            $customer->user_id = $data['user_id'];
        } elseif (! $customer->exists) {
            $customer->user_id = $request->user()->id;
        }

        $customer->save();
    }
}
