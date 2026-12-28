<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\PaymentProvider;
use App\Rules\Amount;
use App\Services\FundWallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FundingController extends Controller
{
    public function create(): View
    {
        return view('payments.create');
    }

    public function store(Request $request, PaymentProvider $provider): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', new Amount]]);

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'reference' => (string) Str::uuid(),
            'amount' => Money::toKobo($data['amount']),
        ]);

        return redirect()->away($provider->checkoutUrl($payment));
    }

    public function callback(Request $request, Payment $payment, PaymentProvider $provider, FundWallet $fund): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        if (! $provider->isPaid($payment)) {
            return to_route('dashboard')->with('status', 'Payment not completed.');
        }

        $fund->credit($payment);

        return to_route('dashboard')->with('status', Money::format($payment->amount).' added.');
    }
}
