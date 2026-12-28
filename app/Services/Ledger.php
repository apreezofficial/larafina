<?php

namespace App\Services;

use App\Exceptions\LedgerException;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The only place balances change. Every movement is one debit and one equal credit. */
class Ledger
{
    public const MAX_AMOUNT = 100_000_000_00;

    /**
     * Moves $amount kobo. Calling again with the same key returns the first
     * transaction instead of moving the money twice.
     */
    public function move(Wallet $from, Wallet $to, int $amount, string $type, string $key, ?string $description = null): Transaction
    {
        if ($amount < 1 || $amount > self::MAX_AMOUNT) {
            throw new LedgerException('Enter a valid amount.');
        }
        if ($from->is($to)) {
            throw new LedgerException('You cannot send money to yourself.');
        }

        try {
            return DB::transaction(function () use ($from, $to, $amount, $type, $key, $description) {
                if ($existing = $this->replay($from, $to, $amount, $key)) {
                    return $existing;
                }

                $transaction = Transaction::create([
                    'reference' => (string) Str::uuid(),
                    'type' => $type,
                    'amount' => $amount,
                    'description' => $description,
                    'idempotency_key' => $key,
                ]);

                // Always touch wallets in id order so two opposite transfers cannot deadlock.
                $legs = [$from->id => -$amount, $to->id => $amount];
                ksort($legs);

                foreach ($legs as $walletId => $change) {
                    $query = Wallet::query()->whereKey($walletId);
                    // User wallets may not go negative; the check and the debit are one statement.
                    if ($change < 0 && $walletId === $from->id && $from->user_id !== null) {
                        $query->where('balance', '>=', $amount);
                    }
                    if ($query->increment('balance', $change) !== 1) {
                        throw new LedgerException('Insufficient balance.');
                    }
                    $transaction->entries()->create([
                        'wallet_id' => $walletId,
                        'amount' => $change,
                        'balance_after' => Wallet::query()->whereKey($walletId)->value('balance'),
                    ]);
                }

                return $transaction;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $e) {
            // Another request with the same key committed first.
            return $this->replay($from, $to, $amount, $key) ?? throw $e;
        }
    }

    /** @return list<string> Problems found; empty when the books balance. */
    public function check(): array
    {
        $problems = [];

        foreach (DB::table('entries')->select('transaction_id')->groupBy('transaction_id')->havingRaw('SUM(amount) <> 0')->pluck('transaction_id') as $id) {
            $problems[] = "Transaction {$id} does not balance.";
        }

        foreach (Wallet::query()->withSum('entries', 'amount')->lazyById() as $wallet) {
            if ($wallet->balance !== (int) $wallet->entries_sum_amount) {
                $problems[] = "Wallet {$wallet->id} balance does not match its entries.";
            }
        }

        return $problems;
    }

    private function replay(Wallet $from, Wallet $to, int $amount, string $key): ?Transaction
    {
        $transaction = Transaction::query()->where('idempotency_key', $key)->first();

        if ($transaction === null) {
            return null;
        }

        $same = $transaction->amount === $amount
            && $transaction->entries()->where('wallet_id', $from->id)->where('amount', -$amount)->exists()
            && $transaction->entries()->where('wallet_id', $to->id)->where('amount', $amount)->exists();

        return $same ? $transaction : throw new LedgerException('This form was already used. Reload and try again.');
    }
}
