<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        Gate::authorize('update', $customer);

        $activity = $customer->activities()->make($request->validate([
            'type' => ['required', Rule::in(array_keys(Activity::TYPES))],
            'description' => ['required', 'string', 'max:2000'],
            'remind_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]));
        $activity->user()->associate($request->user());
        $activity->save();

        return back()->with('success', 'Aktivite eklendi.');
    }

    public function complete(Activity $activity)
    {
        Gate::authorize('update', $activity->customer);

        $activity->completed_at ??= now();
        $activity->save();

        return back()->with('success', 'Hatırlatma tamamlandı.');
    }

    public function destroy(Activity $activity)
    {
        Gate::authorize('update', $activity->customer);
        $activity->delete();

        return back()->with('success', 'Aktivite silindi.');
    }
}
