<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PinController extends Controller
{
    public function edit(): View
    {
        return view('pin');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'current_password'],
            'pin' => ['required', 'digits:4', 'confirmed'],
        ]);

        $request->user()->update(['pin' => $data['pin']]);
        RateLimiter::clear("pin:{$request->user()->id}");

        return to_route('dashboard')->with('status', 'PIN changed.');
    }
}
