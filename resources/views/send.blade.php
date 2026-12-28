<x-layout title="Send money">
    <h1 class="text-2xl font-semibold">Send money</h1>
    <p class="text-sm text-slate-500">Balance: {{ \App\Support\Money::format($wallet->balance) }}</p>
    <form method="post" action="{{ route('send') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="key" value="{{ $key }}">
        <x-field name="email" label="Recipient email" type="email" required autofocus />
        <x-field name="amount" label="Amount (₦)" inputmode="decimal" required />
        @if ($fee > 0)
            <p class="text-sm text-slate-500">Fee: {{ \App\Support\Money::format($fee) }}</p>
        @endif
        <x-field name="note" label="Note (optional)" maxlength="100" />
        <x-field name="pin" label="PIN" type="password" inputmode="numeric" maxlength="4" autocomplete="off" required />
        <x-button>Send</x-button>
    </form>
</x-layout>
