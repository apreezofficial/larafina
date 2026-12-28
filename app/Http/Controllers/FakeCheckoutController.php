<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\FakeGateway;
use App\Payments\Gateways;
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

    public function pay(Request $request, Payment $payment, FakeGateway $gateway): RedirectResponse
    {
        $this->guard($request, $payment);
        $gateway->pay($payment);

        return to_route('payments.callback', $payment);
    }

    private function guard(Request $request, Payment $payment): void
    {
        abort_unless($payment->gateway === 'fake' && array_key_exists('fake', app(Gateways::class)->enabled()), 404);
        abort_unless($payment->user_id === $request->user()->id, 404);
    }
}
