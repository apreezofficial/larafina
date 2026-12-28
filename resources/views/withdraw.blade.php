<x-layout title="Withdraw">
    <h1 class="text-2xl font-semibold">Withdraw</h1>
    <p class="text-sm text-slate-500">Balance: {{ \App\Support\Money::format($wallet->balance) }}</p>
    <form method="post" action="{{ route('withdraw') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="key" value="{{ $key }}">
        <x-field name="amount" label="Amount (₦)" inputmode="decimal" required autofocus />
        @if ($fee > 0)
            <p class="text-sm text-slate-500">Fee: {{ \App\Support\Money::format($fee) }}</p>
        @endif
        <x-field name="bank_name" label="Bank" required />
        <x-field name="account_number" label="Account number" inputmode="numeric" maxlength="10" required />
        <x-field name="account_name" label="Account name" required />
        <x-field name="pin" label="PIN" type="password" inputmode="numeric" maxlength="4" autocomplete="off" required />
        <x-button>Withdraw</x-button>
    </form>
    @if ($withdrawals->isNotEmpty())
        <ul class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white text-sm">
            @foreach ($withdrawals as $withdrawal)
                <li class="flex justify-between gap-4 px-4 py-3">
                    <span>{{ \App\Support\Money::format($withdrawal->amount) }} · {{ $withdrawal->bank_name }}</span>
                    <span class="text-slate-500">{{ ucfirst($withdrawal->status) }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
