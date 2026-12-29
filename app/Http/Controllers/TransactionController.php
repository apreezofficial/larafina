<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __invoke(Request $request, Transaction $transaction): View
    {
        // Only the two sides of a transaction may see it.
        $entry = Entry::query()->whereBelongsTo($transaction)->whereBelongsTo($request->user()->wallet)->firstOrFail();

        return view('receipt', [
            'entry' => $entry,
            'other' => $transaction->entries()->where('wallet_id', '!=', $entry->wallet_id)->first()?->wallet->user,
        ]);
    }
}
