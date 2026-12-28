<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\Gateways;
use App\Rules\Amount;
use App\Services\FundWallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class FundingController extends Controller
{
    public function create(Gateways $gateways): View
    {
        return view('payments.create', ['gateways' => $gateways->enabled()]);
    }

    public function store(Request $request, Gateways $gateways): RedirectResponse
    {
        $enabled = $gateways->enabled();
        $data = $request->validate([
            'amount' => ['required', new Amount],
            'gateway' => ['required', Rule::in(array_keys($enabled))],
        ]);

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'reference' => (string) Str::uuid(),
            'amount' => Money::toKobo($data['amount']),
            'gateway' => $data['gateway'],
        ]);

        try {
            return redirect()->away($enabled[$data['gateway']]->checkoutUrl($payment));
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['amount' => 'Could not start the payment. Try again.']);
        }
    }

    public function callback(Request $request, Payment $payment, Gateways $gateways, FundWallet $fund): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 404);

        try {
            $paid = $payment->status === 'successful' || $gateways->get($payment->gateway)->isPaid($payment);
        } catch (Throwable $e) {
            report($e);
            $paid = false;
        }

        if (! $paid) {
            return to_route('dashboard')->with('status', 'Payment not confirmed yet.');
        }

        $fund->credit($payment);

        return to_route('dashboard')->with('status', Money::format($payment->amount).' added.');
    }
}
