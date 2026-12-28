<?php

namespace App\Http\Controllers;

use App\Exceptions\LedgerException;
use App\Models\Withdrawal;
use App\Rules\Amount;
use App\Services\Fees;
use App\Services\TransactionPin;
use App\Services\Withdrawals;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WithdrawalController extends Controller
{
    public function create(Request $request): View
    {
        return view('withdraw', [
            'wallet' => $request->user()->wallet,
            'fee' => Fees::withdrawal(),
            'key' => old('key', (string) Str::uuid()),
            'withdrawals' => Withdrawal::query()->where('user_id', $request->user()->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function store(Request $request, Withdrawals $withdrawals, TransactionPin $pin): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', new Amount],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'digits:10'],
            'account_name' => ['required', 'string', 'max:100'],
            'pin' => ['required', 'digits:4'],
            'key' => ['required', 'uuid'],
        ]);

        $pin->verify($request->user(), $data['pin']);
        $amount = Money::toKobo($data['amount']);

        try {
            $withdrawals->request($request->user(), $amount, $request->only('bank_name', 'account_number', 'account_name'), $data['key']);
        } catch (LedgerException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return to_route('withdraw')->with('status', 'Withdrawal of '.Money::format($amount).' requested.');
    }

    public function paid(Request $request, Withdrawal $withdrawal, Withdrawals $withdrawals): RedirectResponse
    {
        return $this->decide(fn () => $withdrawals->markPaid($withdrawal, $request->user()), 'Marked as paid.');
    }

    public function reject(Request $request, Withdrawal $withdrawal, Withdrawals $withdrawals): RedirectResponse
    {
        return $this->decide(fn () => $withdrawals->reject($withdrawal, $request->user()), 'Rejected and refunded.');
    }

    private function decide(callable $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (LedgerException $e) {
            $message = $e->getMessage();
        }

        return to_route('admin')->with('status', $message);
    }
}
