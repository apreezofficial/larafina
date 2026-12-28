<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class FundWallet
{
    public function __construct(private Ledger $ledger) {}

    /** Credits a paid payment. Safe to call many times, e.g. from both a callback and a webhook. */
    public function credit(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $this->ledger->move(
                Wallet::system(Wallet::FUNDING),
                $payment->user->wallet,
                $payment->amount,
                'funding',
                "payment:{$payment->reference}",
                'Wallet funding',
            );

            $payment->update(['status' => 'successful']);
        });
    }
}
