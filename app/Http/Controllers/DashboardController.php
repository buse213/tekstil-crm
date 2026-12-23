<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Customer;
use App\Models\Opportunity;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Her aşamadaki fırsat sayısı ve toplam tutar
        $stages = Opportunity::visibleTo($user)
            ->selectRaw('stage, COUNT(*) as adet, SUM(estimated_amount) as tutar')
            ->groupBy('stage')
            ->get()
            ->toBase() // except() id'ye değil aşama adına baksın
            ->keyBy('stage');

        $open = $stages->except(Opportunity::CLOSED_STAGES);
        $won = (int) ($stages->get('kazanildi')?->adet ?? 0);
        $lost = (int) ($stages->get('kaybedildi')?->adet ?? 0);

        $wonThisMonth = Opportunity::visibleTo($user)
            ->where('stage', 'kazanildi')
            ->whereBetween('closed_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('estimated_amount');

        // Gecikenler ve önümüzdeki 7 gün
        $reminders = Activity::with('customer')
            ->visibleTo($user)
            ->whereNull('completed_at')
            ->whereNotNull('remind_at')
            ->whereDate('remind_at', '<=', today()->addDays(7))
            ->orderBy('remind_at')
            ->get();

        return view('dashboard', [
            'stages' => $stages,
            'maxAmount' => max((float) $stages->max('tutar'), 1),
            'customerCount' => Customer::visibleTo($user)->count(),
            'openCount' => $open->sum('adet'),
            'openAmount' => (float) $open->sum('tutar'),
            'wonThisMonth' => (float) $wonThisMonth,
            'winRate' => $won + $lost > 0 ? round($won / ($won + $lost) * 100) : null,
            'reminders' => $reminders,
        ]);
    }
}
