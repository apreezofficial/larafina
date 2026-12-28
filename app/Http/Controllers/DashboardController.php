<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $wallet = $request->user()->wallet;

        return view('dashboard', [
            'wallet' => $wallet,
            'entries' => $wallet->history()->limit(5)->get(),
        ]);
    }
}
