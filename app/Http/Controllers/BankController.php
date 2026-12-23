<?php

namespace App\Http\Controllers;

use App\Models\BankRate;
use App\Models\Currency;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BankController extends Controller
{
    public function index(Request $request)
    {
        $currencies = Currency::whereIn('abbreviation', ['USD', 'EUR', 'RUB'])->get();

        $currencyAbbr = $request->get('currency', 'USD');
        $action = $request->get('action', 'buy');
        $bank = $request->get('bank');

        $currency = $currencies->firstWhere('abbreviation', $currencyAbbr);
        $column = $action === 'sell' ? 'sell_rate' : 'buy_rate';
        $order = $action === 'sell' ? 'asc' : 'desc';

        $query = BankRate::with('currency')
            ->where('city', 'Минск')
            ->whereNotNull($column);

        if ($currency) {
            $query->where('currency_id', $currency->id);
        }

        if ($bank) {
            $query->where('bank_name', 'like', "%{$bank}%");
        }

        $rates = $query->orderBy($column, $order)->paginate(50)->withQueryString();

        $banks = BankRate::where('city', 'Минск')
            ->distinct()
            ->orderBy('bank_name')
            ->pluck('bank_name');

        return Inertia::render('Banks/Index', [
            'rates' => $rates,
            'currencies' => $currencies,
            'banks' => $banks,
            'currencyAbbr' => $currencyAbbr,
            'action' => $action,
            'bank' => $bank,
        ]);
    }
}
