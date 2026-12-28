<?php

namespace App\Http\Controllers;

use App\Exceptions\LedgerException;
use App\Models\User;
use App\Rules\Amount;
use App\Services\Fees;
use App\Services\SendMoney;
use App\Services\TransactionPin;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function create(Request $request): View
    {
        return view('send', [
            'wallet' => $request->user()->wallet,
            // Sent with the form so a double click or a retry moves the money once.
            'key' => old('key', (string) Str::uuid()),
            'fee' => Fees::transfer(),
        ]);
    }

    public function store(Request $request, SendMoney $money, TransactionPin $pin): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'amount' => ['required', new Amount],
            'note' => ['nullable', 'string', 'max:100'],
            'pin' => ['required', 'digits:4'],
            'key' => ['required', 'uuid'],
        ]);

        $sender = $request->user();
        $recipient = User::query()->where('email', Str::lower($data['email']))->first()
            ?? throw ValidationException::withMessages(['email' => 'No user has that email.']);

        $pin->verify($sender, $data['pin']);
        $amount = Money::toKobo($data['amount']);

        try {
            $money->send($sender->wallet, $recipient->wallet, $amount, "transfer:{$sender->id}:{$data['key']}", $data['note'] ?? null);
        } catch (LedgerException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return to_route('dashboard')->with('status', Money::format($amount)." sent to {$recipient->name}.");
    }
}
