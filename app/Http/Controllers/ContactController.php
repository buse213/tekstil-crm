<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ContactController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        Gate::authorize('update', $customer);

        $customer->contacts()->create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ]));

        return back()->with('success', 'Kişi eklendi.');
    }

    public function destroy(Contact $contact)
    {
        Gate::authorize('update', $contact->customer);
        $contact->delete();

        return back()->with('success', 'Kişi silindi.');
    }
}
