<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\FakeProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FakeCheckoutController extends Controller
{
    public function show(Request $request, Payment $payment): View
    {
        $this->guard($request, $payment);

        return view('payments.fake', ['payment' => $payment]);
    }

    public function pay(Request $request, Payment $payment, FakeProvider $provider): RedirectResponse
    {
        $this->guard($request, $payment);
        $provider->pay($payment);

        return to_route('payments.callback', $payment);
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_if(app()->isProduction() || config('wallet.provider') !== 'fake', 404);
        abort_unless($payment->user_id === $request->user()->id, 404);
    }
}
