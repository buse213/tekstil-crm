<?php

namespace App\Http\Controllers;

use App\Models\Opportunity;
use App\Models\Sample;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SampleController extends Controller
{
    public function store(Request $request, Opportunity $opportunity)
    {
        Gate::authorize('update', $opportunity->customer);

        $opportunity->samples()->create($request->validate([
            'fabric' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:100'],
        ]));

        return back()->with('success', 'Numune eklendi.');
    }

    public function update(Request $request, Sample $sample)
    {
        Gate::authorize('update', $sample->opportunity->customer);

        $sample->fill($request->validate([
            'status' => ['required', Rule::in(array_keys(Sample::STATUSES))],
        ]));

        if ($sample->status === 'gonderildi') {
            $sample->sent_at ??= today();
        }

        $sample->save();

        return back()->with('success', 'Numune güncellendi.');
    }

    public function destroy(Sample $sample)
    {
        Gate::authorize('update', $sample->opportunity->customer);
        $sample->delete();

        return back()->with('success', 'Numune silindi.');
    }
}
