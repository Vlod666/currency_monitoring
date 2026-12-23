<?php

namespace App\Http\Controllers;

use App\Models\BankRate;
use App\Models\BvfbTrade;
use App\Models\Currency;
use App\Models\NbrbRate;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $currencyIds = Currency::whereIn('abbreviation', ['USD', 'EUR', 'RUB'])->pluck('id');

        $nbrbHistory = NbrbRate::with('currency')
            ->whereIn('currency_id', $currencyIds)
            ->where('rate_date', '>=', now()->subDays(10))
            ->orderBy('rate_date')
            ->get()
            ->groupBy(fn ($r) => $r->currency->abbreviation);

        $bvfbToday = BvfbTrade::with('currency')
            ->whereDate('trade_date', today())
            ->get();

        $usd = Currency::where('abbreviation', 'USD')->first();

        $bestBuyUsd = $usd ? BankRate::where('currency_id', $usd->id)
            ->where('city', 'Минск')
            ->whereNotNull('buy_rate')
            ->orderByDesc('buy_rate')
            ->take(5)
            ->get() : collect();

        $bestSellUsd = $usd ? BankRate::where('currency_id', $usd->id)
            ->where('city', 'Минск')
            ->whereNotNull('sell_rate')
            ->orderBy('sell_rate')
            ->take(5)
            ->get() : collect();

        return Inertia::render('Dashboard', [
            'nbrbHistory' => $nbrbHistory,
            'bvfbToday' => $bvfbToday,
            'bestBuyUsd' => $bestBuyUsd,
            'bestSellUsd' => $bestSellUsd,
        ]);
    }
}
