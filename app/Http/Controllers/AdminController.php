<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __invoke(): View
    {
        return view('admin', [
            'userCount' => User::count(),
            'totalBalance' => (int) Wallet::query()->whereNotNull('user_id')->sum('balance'),
            'users' => User::query()->with('wallet')->latest('id')->paginate(20),
            'transactions' => Transaction::query()->with('entries.wallet.user')->latest('id')->limit(20)->get(),
        ]);
    }
}
