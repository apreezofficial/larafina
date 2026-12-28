<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class SendMoney
{
    public function __construct(private Ledger $ledger) {}

    /** A transfer and its fee happen together or not at all. */
    public function send(Wallet $from, Wallet $to, int $amount, string $key, ?string $note = null): Transaction
    {
        $fees = Wallet::system(Wallet::FEES);
        $fee = Fees::transfer();

        return DB::transaction(function () use ($from, $to, $amount, $key, $note, $fees, $fee) {
            // Locked in id order: retries of one transfer take turns, and opposite transfers cannot deadlock.
            Wallet::query()->whereKey([$from->id, $to->id])->orderBy('id')->lockForUpdate()->get();

            $transaction = $this->ledger->move($from, $to, $amount, 'transfer', $key, $note);

            // A replayed request has already paid its fee.
            if ($fee > 0 && $transaction->wasRecentlyCreated) {
                $this->ledger->move($from, $fees, $fee, 'fee', "fee:{$key}", 'Transfer fee');
            }

            return $transaction;
        }, attempts: 3);
    }
}
