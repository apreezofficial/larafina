<?php

namespace App\Services;

use App\Exceptions\LedgerException;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;

/**
 * A request moves the money out of the user's wallet into a holding account.
 * An admin then pays it out by bank and marks it paid, or rejects it.
 */
class Withdrawals
{
    public function __construct(private Ledger $ledger) {}

    /** @param array{bank_name: string, account_number: string, account_name: string} $bank */
    public function request(User $user, int $amount, array $bank, string $key): Withdrawal
    {
        $held = Wallet::system(Wallet::HELD);
        $fee = Fees::withdrawal();

        return DB::transaction(function () use ($user, $amount, $bank, $key, $held, $fee) {
            $wallet = Wallet::query()->lockForUpdate()->findOrFail($user->wallet->id);

            $existing = Withdrawal::query()->where('user_id', $user->id)->where('key', $key)->first();
            if ($existing !== null) {
                $same = $existing->amount === $amount && $existing->account_number === $bank['account_number'];

                return $same ? $existing : throw new LedgerException('This form was already used. Reload and try again.');
            }

            $withdrawal = Withdrawal::create([...$bank, 'user_id' => $user->id, 'amount' => $amount, 'fee' => $fee, 'key' => $key]);
            $last4 = substr($bank['account_number'], -4);

            $this->ledger->move($wallet, $held, $amount, 'withdrawal', "withdrawal:{$withdrawal->id}", "Withdrawal to {$bank['bank_name']} ••••{$last4}");

            if ($fee > 0) {
                $this->ledger->move($wallet, $held, $fee, 'fee', "withdrawal-fee:{$withdrawal->id}", 'Withdrawal fee');
            }

            return $withdrawal;
        }, attempts: 3);
    }

    /** Call only after the money has actually been sent to the user's bank. */
    public function markPaid(Withdrawal $withdrawal, User $admin): void
    {
        $this->decide($withdrawal, $admin, 'paid', function (Withdrawal $w, Wallet $held, Wallet $bank, Wallet $fees) {
            $this->ledger->move($held, $bank, $w->amount, 'payout', "payout:{$w->id}", 'Paid to bank');

            if ($w->fee > 0) {
                $this->ledger->move($held, $fees, $w->fee, 'fee', "payout-fee:{$w->id}", 'Withdrawal fee');
            }
        });
    }

    /** Returns the amount and the fee to the user. */
    public function reject(Withdrawal $withdrawal, User $admin): void
    {
        $this->decide($withdrawal, $admin, 'rejected', function (Withdrawal $w, Wallet $held) {
            $this->ledger->move($held, $w->user->wallet, $w->amount + $w->fee, 'refund', "refund:{$w->id}", 'Withdrawal refunded');
        });
    }

    private function decide(Withdrawal $withdrawal, User $admin, string $status, callable $move): void
    {
        $held = Wallet::system(Wallet::HELD);
        $bank = Wallet::system(Wallet::BANK);
        $fees = Wallet::system(Wallet::FEES);

        DB::transaction(function () use ($withdrawal, $admin, $status, $move, $held, $bank, $fees) {
            // Locked so that it can be paid or refunded, never both.
            $locked = Withdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            if ($locked->status !== 'pending') {
                throw new LedgerException("This withdrawal is already {$locked->status}.");
            }

            $move($locked, $held, $bank, $fees);
            $locked->update(['status' => $status, 'decided_by' => $admin->id]);
        }, attempts: 3);
    }
}
