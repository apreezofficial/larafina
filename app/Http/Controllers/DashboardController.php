<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $wallet = $request->user()->wallet;
        $month = fn () => Entry::query()->whereBelongsTo($wallet)->where('created_at', '>=', now()->startOfMonth());

        return view('dashboard', [
            'wallet' => $wallet,
            'entries' => $wallet->history()->limit(5)->get(),
            'moneyIn' => (int) $month()->where('amount', '>', 0)->sum('amount'),
            'moneyOut' => -(int) $month()->where('amount', '<', 0)->sum('amount'),
        ]);
    }
}
